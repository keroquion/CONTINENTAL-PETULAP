<?php
// Conexión a la base de datos con PDO.
// Los datos de acceso NO están en el código: se leen de un archivo .ini
// que vive fuera de la carpeta pública del servidor.
//   - En el hosting: /home/<usuario>/pa03_privado/db.ini
//   - En local: se puede indicar otra ruta con la variable PA03_DB_INI
// Formato del archivo (ver db.ini.ejemplo):
//   [db]
//   host=localhost
//   name=petumjvq_pa03
//   user=...
//   pass="..."

function conexion(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $ruta = getenv('PA03_DB_INI') ?: dirname(__DIR__, 3) . '/pa03_privado/db.ini';
    $cfg = @parse_ini_file($ruta, true);
    if (!$cfg || empty($cfg['db'])) {
        http_response_code(500);
        exit('No se encontró la configuración de la base de datos.');
    }
    $db = $cfg['db'];

    $pdo = new PDO(
        "mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4",
        $db['user'],
        $db['pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // la conexión se reutiliza entre peticiones del mismo proceso
            PDO::ATTR_PERSISTENT         => true,
        ]
    );
    return $pdo;
}

function h($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}
