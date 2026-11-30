-- PA03 - 04_medicion_antes.sql
-- Consultas tal como las escribí en la primera versión, ANTES de crear índices.
-- Ejecutar con:  mariadb -t -vvv nombre_bd < 04_medicion_antes.sql
-- EXPLAIN muestra el plan; ANALYZE ejecuta la consulta y agrega las filas
-- reales (r_rows) y el tiempo dentro del motor (r_total_time_ms).

-- Consulta 1: buscar por serie
EXPLAIN
SELECT * FROM equipos e
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.serie = 'SN060AFC8A';

ANALYZE
SELECT * FROM equipos e
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.serie = 'SN060AFC8A';

-- Consulta 2: historial de un cliente por DNI
EXPLAIN
SELECT * FROM equipos e
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE c.dni = '52306682'
ORDER BY e.fecha_ingreso DESC;

-- Consulta 3: bandeja de equipos en reparación
EXPLAIN
SELECT * FROM equipos e
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.estado = 'reparacion'
ORDER BY e.fecha_ingreso DESC
LIMIT 20;

-- Consulta 4: reporte de octubre por marca
EXPLAIN
SELECT m.nombre AS marca, COUNT(*) AS equipos, SUM(e.costo) AS total
FROM equipos e
INNER JOIN marcas m ON m.id = e.marca_id
WHERE YEAR(e.fecha_ingreso) = 2026 AND MONTH(e.fecha_ingreso) = 10
GROUP BY m.nombre
ORDER BY equipos DESC;

-- Índices que existen en este momento (solo las llaves primarias)
SHOW INDEX FROM equipos;
