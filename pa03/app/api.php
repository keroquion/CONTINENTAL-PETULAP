<?php
// API del CRUD de equipos. Responde siempre en JSON.
// Todas las consultas usan sentencias preparadas (marcadores ?), así el
// texto que escribe el usuario nunca se mezcla con el SQL.
require __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');

const ESTADOS = ['recibido', 'diagnostico', 'reparacion', 'listo', 'entregado'];
const POR_PAGINA = 20;

function responder($datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Revisa los datos del formulario y devuelve la lista de errores.
function validar(array $d): array
{
    $errores = [];
    if (!preg_match('/^\d{8}$/', $d['dni'] ?? '')) $errores[] = 'El DNI debe tener 8 dígitos.';
    if (empty($d['marca_id']))                     $errores[] = 'Elige una marca.';
    if (strlen(trim($d['serie'] ?? '')) < 4)       $errores[] = 'La serie es muy corta.';
    if (trim($d['modelo'] ?? '') === '')           $errores[] = 'Escribe el modelo.';
    if (trim($d['falla'] ?? '') === '')            $errores[] = 'Describe la falla.';
    if (!in_array($d['estado'] ?? '', ESTADOS, true)) $errores[] = 'Estado no válido.';
    if (!is_numeric($d['costo'] ?? '') || $d['costo'] < 0) $errores[] = 'El costo debe ser un número positivo.';
    return $errores;
}

function idCliente(PDO $db, string $dni): ?int
{
    $st = $db->prepare('SELECT id FROM clientes WHERE dni = ?');
    $st->execute([$dni]);
    $id = $st->fetchColumn();
    return $id ? (int) $id : null;
}

$db = conexion();
$accion = $_GET['accion'] ?? '';
$entrada = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    switch ($accion) {

        case 'marcas':
            responder($db->query('SELECT id, nombre FROM marcas ORDER BY nombre')->fetchAll());

        case 'resumen':
            // cuántos equipos hay en cada estado (usa idx_equipos_estado_fecha)
            $filas = $db->query('SELECT estado, COUNT(*) AS total FROM equipos GROUP BY estado')->fetchAll();
            responder(array_column($filas, 'total', 'estado'));

        case 'cliente':
            $st = $db->prepare('SELECT id, dni, nombres, telefono FROM clientes WHERE dni = ?');
            $st->execute([$_GET['dni'] ?? '']);
            $cliente = $st->fetch();
            $cliente ? responder($cliente) : responder(['error' => 'No hay un cliente con ese DNI.'], 404);

        case 'listar':
            // READ: lista paginada con el nombre del cliente y de la marca (INNER JOIN)
            $donde = [];
            $params = [];
            $estado = $_GET['estado'] ?? '';
            if (in_array($estado, ESTADOS, true)) {
                $donde[] = 'e.estado = ?';
                $params[] = $estado;
            }
            $buscar = strtoupper(trim($_GET['buscar'] ?? ''));
            if (preg_match('/^\d{8}$/', $buscar)) {
                $donde[] = 'c.dni = ?';          // usa uq_clientes_dni
                $params[] = $buscar;
            } elseif ($buscar !== '') {
                $donde[] = 'e.serie = ?';        // usa idx_equipos_serie
                $params[] = $buscar;
            }
            $where = $donde ? 'WHERE ' . implode(' AND ', $donde) : '';
            $desde = '
                FROM equipos e
                INNER JOIN clientes c ON c.id = e.cliente_id
                INNER JOIN marcas   m ON m.id = e.marca_id ' . $where;

            $st = $db->prepare('SELECT COUNT(*) ' . $desde);
            $st->execute($params);
            $total = (int) $st->fetchColumn();

            $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
            $offset = ($pagina - 1) * POR_PAGINA;
            $st = $db->prepare('
                SELECT e.id, e.serie, e.modelo, e.falla, e.estado, e.costo,
                       DATE_FORMAT(e.fecha_ingreso, "%d/%m/%Y %H:%i") AS fecha,
                       c.dni, c.nombres AS cliente, m.nombre AS marca ' . $desde . '
                ORDER BY e.fecha_ingreso DESC, e.id DESC
                LIMIT ' . POR_PAGINA . ' OFFSET ' . $offset);
            $st->execute($params);
            responder([
                'total'   => $total,
                'pagina'  => $pagina,
                'paginas' => max(1, (int) ceil($total / POR_PAGINA)),
                'filas'   => $st->fetchAll(),
            ]);

        case 'obtener':
            $st = $db->prepare('
                SELECT e.id, e.marca_id, e.serie, e.modelo, e.falla, e.estado, e.costo,
                       c.dni, c.nombres AS cliente
                FROM equipos e INNER JOIN clientes c ON c.id = e.cliente_id
                WHERE e.id = ?');
            $st->execute([(int) ($_GET['id'] ?? 0)]);
            $fila = $st->fetch();
            $fila ? responder($fila) : responder(['error' => 'Equipo no encontrado.'], 404);

        case 'crear':
            // CREATE
            $errores = validar($entrada);
            $clienteId = $errores ? null : idCliente($db, $entrada['dni']);
            if (!$errores && !$clienteId) $errores[] = 'No hay un cliente con ese DNI.';
            if ($errores) responder(['error' => implode(' ', $errores)], 422);

            $st = $db->prepare('
                INSERT INTO equipos (cliente_id, marca_id, serie, modelo, falla, estado, costo)
                VALUES (?, ?, ?, ?, ?, ?, ?)');
            $st->execute([
                $clienteId, (int) $entrada['marca_id'], strtoupper(trim($entrada['serie'])),
                trim($entrada['modelo']), trim($entrada['falla']), $entrada['estado'], $entrada['costo'],
            ]);
            responder(['ok' => true, 'id' => (int) $db->lastInsertId()], 201);

        case 'actualizar':
            // UPDATE
            $id = (int) ($entrada['id'] ?? 0);
            $errores = validar($entrada);
            $clienteId = $errores ? null : idCliente($db, $entrada['dni']);
            if (!$errores && !$clienteId) $errores[] = 'No hay un cliente con ese DNI.';
            if ($errores) responder(['error' => implode(' ', $errores)], 422);

            $st = $db->prepare('
                UPDATE equipos
                SET cliente_id = ?, marca_id = ?, serie = ?, modelo = ?, falla = ?, estado = ?, costo = ?
                WHERE id = ?');
            $st->execute([
                $clienteId, (int) $entrada['marca_id'], strtoupper(trim($entrada['serie'])),
                trim($entrada['modelo']), trim($entrada['falla']), $entrada['estado'], $entrada['costo'], $id,
            ]);
            responder(['ok' => true]);

        case 'eliminar':
            // DELETE
            $st = $db->prepare('DELETE FROM equipos WHERE id = ?');
            $st->execute([(int) ($entrada['id'] ?? 0)]);
            $st->rowCount() ? responder(['ok' => true]) : responder(['error' => 'Equipo no encontrado.'], 404);

        default:
            responder(['error' => 'Acción no válida.'], 400);
    }
} catch (PDOException $e) {
    error_log('PA03: ' . $e->getMessage());
    responder(['error' => 'Error en la base de datos.'], 500);
}
