<?php
// Laboratorio de consultas: ejecuta cada consulta de la aplicación en su
// versión original ("antes") y en su versión optimizada ("después") y muestra
// el plan de ejecución (EXPLAIN), el costo, el tiempo y las filas leídas.
//
// El "antes" se reproduce con IGNORE INDEX: el motor hace como si los
// índices nuevos no existieran, igual que en la primera versión del esquema.
require __DIR__ . '/conexion.php';

$db = conexion();
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);

// ---------- índices que existen ahora ----------
$indices = $db->query("
    SELECT TABLE_NAME AS tabla, INDEX_NAME AS indice,
           GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columnas, NON_UNIQUE
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('marcas','clientes','equipos')
    GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
    ORDER BY FIELD(TABLE_NAME,'marcas','clientes','equipos'), INDEX_NAME = 'PRIMARY' DESC, INDEX_NAME
")->fetchAll();

$nombres = array_column($indices, 'indice');
$ignorar = function (array $lista) use ($nombres): string {
    $existen = array_values(array_intersect($lista, $nombres));
    return $existen ? 'IGNORE INDEX (' . implode(', ', $existen) . ')' : '';
};
$IE = $ignorar(['idx_equipos_cliente', 'idx_equipos_marca', 'idx_equipos_serie', 'idx_equipos_estado_fecha', 'idx_equipos_fecha']);
$IC = $ignorar(['uq_clientes_dni']);
$optimizado = $IE !== '';

// ---------- las 4 consultas ----------
$consultas = [
    [
        'titulo'   => '1. Buscar un equipo por número de serie',
        'uso'      => 'Recepción escribe la serie para ubicar una laptop.',
        'problema' => 'Sin índice en serie el motor revisa las 10 000 filas para encontrar una sola. Además SELECT * trae las 15 columnas de las tres tablas aunque la pantalla usa seis.',
        'cambio'   => 'Índice idx_equipos_serie y solo las columnas que se muestran.',
        'params'   => ['SN060AFC8A'],
        'antes'    => "SELECT *
FROM equipos e $IE
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.serie = ?",
        'despues'  => "SELECT e.id, e.serie, e.modelo, e.estado,
       c.nombres AS cliente, m.nombre AS marca
FROM equipos e
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.serie = ?",
    ],
    [
        'titulo'   => '2. Historial de un cliente por DNI',
        'uso'      => 'Cuando un cliente vuelve, se revisan sus equipos anteriores.',
        'problema' => 'El DNI no tenía índice (recorre 3 000 clientes) y la columna de unión equipos.cliente_id tampoco, así que el JOIN vuelve a recorrer los 10 000 equipos.',
        'cambio'   => 'Índice único uq_clientes_dni, índice idx_equipos_cliente (que también usa la llave foránea) y columnas concretas.',
        'params'   => ['52306682'],
        'antes'    => "SELECT *
FROM equipos e $IE
INNER JOIN clientes c $IC ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE c.dni = ?
ORDER BY e.fecha_ingreso DESC",
        'despues'  => "SELECT e.id, e.serie, e.modelo, e.falla, e.estado, e.fecha_ingreso,
       m.nombre AS marca
FROM clientes c
INNER JOIN equipos e ON e.cliente_id = c.id
INNER JOIN marcas m  ON m.id = e.marca_id
WHERE c.dni = ?
ORDER BY e.fecha_ingreso DESC",
    ],
    [
        'titulo'   => '3. Bandeja del taller: equipos en reparación',
        'uso'      => 'Los técnicos ven los 20 equipos más recientes de un estado.',
        'problema' => 'Para devolver 20 filas el motor lee toda la tabla, separa las que están en reparación y las ordena en memoria (filesort).',
        'cambio'   => 'Índice compuesto idx_equipos_estado_fecha (estado, fecha_ingreso): las filas ya salen filtradas y ordenadas, y el motor se detiene en la fila 20.',
        'params'   => ['reparacion'],
        'antes'    => "SELECT *
FROM equipos e $IE
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.estado = ?
ORDER BY e.fecha_ingreso DESC
LIMIT 20",
        'despues'  => "SELECT e.id, e.serie, e.modelo, e.falla, e.fecha_ingreso,
       c.nombres AS cliente, m.nombre AS marca
FROM equipos e
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.estado = ?
ORDER BY e.fecha_ingreso DESC
LIMIT 20",
    ],
    [
        'titulo'   => '4. Reporte de ingresos de octubre por marca',
        'uso'      => 'Gerencia revisa cuántos equipos entraron en el mes y cuánto se cobró.',
        'problema' => 'YEAR() y MONTH() se aplican sobre la columna, así que el motor tiene que calcularlos fila por fila y no puede usar un índice de fecha aunque exista (esta consulta "antes" ni siquiera necesita IGNORE INDEX).',
        'cambio'   => 'Se reescribe el WHERE como un rango sobre la columna sin funciones, que sí aprovecha idx_equipos_fecha.',
        'params'   => [],
        'antes'    => "SELECT m.nombre AS marca, COUNT(*) AS equipos, SUM(e.costo) AS total
FROM equipos e
INNER JOIN marcas m ON m.id = e.marca_id
WHERE YEAR(e.fecha_ingreso) = 2026 AND MONTH(e.fecha_ingreso) = 10
GROUP BY m.nombre
ORDER BY equipos DESC",
        'despues'  => "SELECT m.nombre AS marca, COUNT(*) AS equipos, SUM(e.costo) AS total
FROM equipos e
INNER JOIN marcas m ON m.id = e.marca_id
WHERE e.fecha_ingreso >= '2026-10-01' AND e.fecha_ingreso < '2026-11-01'
GROUP BY m.nombre
ORDER BY equipos DESC",
    ],
];

// ---------- medición ----------
function lecturas(PDO $db): int
{
    $total = 0;
    foreach ($db->query("SHOW SESSION STATUS LIKE 'Handler_read%'") as $f) {
        $total += (int) $f['Value'];
    }
    return $total;
}

function buscarClave($arbol, string $clave)
{
    if (!is_array($arbol)) return null;
    if (array_key_exists($clave, $arbol)) return $arbol[$clave];
    foreach ($arbol as $hijo) {
        $v = buscarClave($hijo, $clave);
        if ($v !== null) return $v;
    }
    return null;
}

function medir(PDO $db, string $sql, array $p): array
{
    $st = $db->prepare("EXPLAIN $sql");
    $st->execute($p);
    $plan = $st->fetchAll();

    $st = $db->prepare("EXPLAIN FORMAT=JSON $sql");
    $st->execute($p);
    $costo = buscarClave(json_decode($st->fetchColumn(), true), 'cost');

    $st = $db->prepare("ANALYZE FORMAT=JSON $sql");
    $st->execute($p);
    $analyzeTexto = $st->fetchColumn();
    $analyze = json_decode($analyzeTexto, true);

    // filas que el motor leyó de verdad (contadores Handler_read_*)
    $vacio = lecturas($db);
    $vacio = lecturas($db) - $vacio;          // lo que cuesta leer los contadores
    $inicio = lecturas($db);
    $st = $db->prepare($sql);
    $st->execute($p);
    $resultado = $st->fetchAll();
    $leidas = max(0, lecturas($db) - $inicio - $vacio);

    // tiempo: mediana de 15 ejecuciones
    $tiempos = [];
    for ($i = 0; $i < 15; $i++) {
        $t = hrtime(true);
        $st = $db->prepare($sql);
        $st->execute($p);
        $st->fetchAll();
        $tiempos[] = (hrtime(true) - $t) / 1e6;
    }
    sort($tiempos);

    $tipos = array_unique(array_map(fn($f) => $f['table'] . ': ' . $f['type'], $plan));
    return [
        'plan'      => $plan,
        'acceso'    => implode(' · ', $tipos),
        'costo'     => $costo,
        'motor_ms'  => buscarClave($analyze, 'r_total_time_ms'),
        'ms'        => $tiempos[7],
        'leidas'    => $leidas,
        'devueltas' => count($resultado),
        'analyze'   => json_encode($analyze, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    ];
}

$res = [];
foreach ($consultas as $i => $c) {
    $res[$i] = [
        'antes'   => medir($db, $c['antes'], $c['params']),
        'despues' => medir($db, $c['despues'], $c['params']),
    ];
}

// ---------- costo de escritura (opcional, con botón) ----------
$escritura = null;
if (isset($_GET['escritura'])) {
    $db->exec('DROP TEMPORARY TABLE IF EXISTS t_sin_indices, t_con_indices');
    $db->exec('CREATE TEMPORARY TABLE t_sin_indices ENGINE=InnoDB SELECT * FROM equipos WHERE 1 = 0');
    $db->exec('ALTER TABLE t_sin_indices ADD PRIMARY KEY (id)');
    $db->exec('CREATE TEMPORARY TABLE t_con_indices LIKE equipos');
    $escritura = [];
    foreach (['t_sin_indices', 't_con_indices'] as $tabla) {
        $tiempos = [];
        for ($i = 0; $i < 5; $i++) {
            $db->exec("TRUNCATE TABLE $tabla");
            $t = hrtime(true);
            $db->exec("INSERT INTO $tabla SELECT * FROM equipos");
            $tiempos[] = (hrtime(true) - $t) / 1e6;
        }
        sort($tiempos);
        $escritura[$tabla] = $tiempos[2];
    }
    $escritura['filas'] = (int) $db->query('SELECT COUNT(*) FROM equipos')->fetchColumn();
}

$conteo = $db->query('SELECT (SELECT COUNT(*) FROM marcas) m, (SELECT COUNT(*) FROM clientes) c, (SELECT COUNT(*) FROM equipos) e')->fetch();
$version = $db->query('SELECT VERSION()')->fetchColumn();

function num($v, int $dec = 2): string
{
    return $v === null ? '—' : number_format((float) $v, $dec, '.', ',');
}
function mejora($antes, $despues): string
{
    if (!$antes || $despues === null) return '—';
    return number_format((1 - $despues / $antes) * 100, 1) . ' %';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultas - Petulap</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <nav class="navbar navbar-expand navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.html">Petulap</a>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.html">Equipos</a></li>
                <li class="nav-item"><a class="nav-link active" aria-current="page" href="consultas.php">Consultas</a></li>
            </ul>
        </div>
    </nav>

    <main class="container py-4">
        <h1 class="h3">Análisis de consultas: antes y después</h1>
        <p class="text-secondary">
            Cada vez que se abre esta página se ejecutan de nuevo las consultas en la base real
            (<?= h($version) ?>, <?= num($conteo['e'], 0) ?> equipos, <?= num($conteo['c'], 0) ?> clientes,
            <?= num($conteo['m'], 0) ?> marcas). El tiempo es la mediana de 15 ejecuciones medida desde PHP;
            "filas leídas" sale de los contadores <code>Handler_read_*</code> del motor.
            <?php if (!$optimizado): ?>
                <br><strong class="text-danger">Todavía no se han creado los índices: ambas columnas muestran el estado inicial.</strong>
            <?php endif; ?>
        </p>

        <h2 class="h5 mt-4">Resumen</h2>
        <div class="table-responsive bg-white border rounded mb-4" id="resumen">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Consulta</th><th></th><th>Acceso a equipos</th>
                        <th class="text-end">Costo</th><th class="text-end">Tiempo (ms)</th>
                        <th class="text-end">Filas leídas</th><th class="text-end">Filas devueltas</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($consultas as $i => $c):
                    foreach (['antes' => 'Antes', 'despues' => 'Después'] as $k => $etiqueta):
                        $r = $res[$i][$k];
                        $accesoE = '';
                        foreach ($r['plan'] as $f) if ($f['table'] === 'e') $accesoE = $f['type'] . ($f['key'] ? " ({$f['key']})" : '');
                ?>
                    <tr<?= $k === 'despues' ? ' class="table-success"' : '' ?>>
                        <?php if ($k === 'antes'): ?><td rowspan="2"><?= h($c['titulo']) ?></td><?php endif; ?>
                        <td><?= $etiqueta ?></td>
                        <td><code><?= h($accesoE) ?></code></td>
                        <td class="text-end"><?= num($r['costo'], 4) ?></td>
                        <td class="text-end"><?= num($r['ms'], 3) ?></td>
                        <td class="text-end"><?= num($r['leidas'], 0) ?></td>
                        <td class="text-end"><?= num($r['devueltas'], 0) ?></td>
                    </tr>
                <?php endforeach; endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php foreach ($consultas as $i => $c): ?>
        <section class="bg-white border rounded p-3 mb-4" id="c<?= $i + 1 ?>">
            <h2 class="h5"><?= h($c['titulo']) ?></h2>
            <p class="mb-1"><strong>Para qué se usa:</strong> <?= h($c['uso']) ?></p>
            <p class="mb-1"><strong>Problema:</strong> <?= h($c['problema']) ?></p>
            <p><strong>Cambio aplicado:</strong> <?= h($c['cambio']) ?>
                <?php if ($c['params']): ?><span class="text-secondary">Valor de prueba: <code><?= h(implode(', ', $c['params'])) ?></code></span><?php endif; ?>
            </p>
            <div class="row g-3">
                <?php foreach (['antes' => 'Antes', 'despues' => 'Después'] as $k => $etiqueta): $r = $res[$i][$k]; ?>
                <div class="col-lg-6">
                    <h3 class="h6"><?= $etiqueta ?></h3>
                    <pre class="sql"><?= h($c[$k]) ?></pre>
                    <div class="row text-center g-2 mb-2">
                        <div class="col-3"><div class="small text-secondary">Costo</div><div class="metrica"><?= num($r['costo'], 3) ?></div></div>
                        <div class="col-3"><div class="small text-secondary">Tiempo</div><div class="metrica"><?= num($r['ms'], 2) ?> ms</div></div>
                        <div class="col-3"><div class="small text-secondary">Leídas</div><div class="metrica"><?= num($r['leidas'], 0) ?></div></div>
                        <div class="col-3"><div class="small text-secondary">Devueltas</div><div class="metrica"><?= num($r['devueltas'], 0) ?></div></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered plan mb-1">
                            <thead class="table-light"><tr><th>table</th><th>type</th><th>key</th><th>rows</th><th>Extra</th></tr></thead>
                            <tbody>
                            <?php foreach ($r['plan'] as $f): ?>
                                <tr><td><?= h($f['table']) ?></td><td><?= h($f['type']) ?></td><td><?= h($f['key']) ?></td><td><?= h($f['rows']) ?></td><td><?= h($f['Extra']) ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <details>
                        <summary class="small">Ver ANALYZE FORMAT=JSON (tiempo dentro del motor: <?= num($r['motor_ms'], 3) ?> ms)</summary>
                        <pre class="sql mt-2"><?= h($r['analyze']) ?></pre>
                    </details>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>

        <section class="bg-white border rounded p-3 mb-4" id="escritura">
            <h2 class="h5">El otro lado: costo de los índices al escribir</h2>
            <p>Cada índice es una estructura más que el motor debe actualizar en cada INSERT, UPDATE o DELETE.
               Aquí se copian todas las filas de <code>equipos</code> a dos tablas temporales: una solo con llave primaria
               y otra con los mismos índices que la tabla real.</p>
            <?php if ($escritura): ?>
                <table class="table table-sm w-auto">
                    <tr><th>Tabla temporal</th><th class="text-end">Tiempo para insertar <?= num($escritura['filas'], 0) ?> filas</th></tr>
                    <tr><td>Solo llave primaria</td><td class="text-end"><?= num($escritura['t_sin_indices']) ?> ms</td></tr>
                    <tr><td>Con los índices de equipos</td><td class="text-end"><?= num($escritura['t_con_indices']) ?> ms</td></tr>
                </table>
                <p class="small text-secondary">Mediana de 5 intentos. Diferencia: <?= num(($escritura['t_con_indices'] / max($escritura['t_sin_indices'], 0.001) - 1) * 100, 1) ?> % más lento con índices.</p>
            <?php else: ?>
                <a class="btn btn-outline-secondary" href="consultas.php?escritura=1#escritura">Medir costo de escritura</a>
            <?php endif; ?>
        </section>

        <section class="bg-white border rounded p-3 mb-4">
            <h2 class="h5">Índices actuales</h2>
            <table class="table table-sm plan mb-0">
                <thead class="table-light"><tr><th>Tabla</th><th>Índice</th><th>Columnas</th><th>Único</th></tr></thead>
                <tbody>
                <?php foreach ($indices as $x): ?>
                    <tr><td><?= h($x['tabla']) ?></td><td><?= h($x['indice']) ?></td><td><?= h($x['columnas']) ?></td><td><?= $x['NON_UNIQUE'] ? 'no' : 'sí' ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
