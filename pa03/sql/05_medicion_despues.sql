-- PA03 - 05_medicion_despues.sql
-- Las mismas consultas ya optimizadas, DESPUÉS de ejecutar 03_optimizacion.sql.
-- Ejecutar con:  mariadb -t -vvv nombre_bd < 05_medicion_despues.sql

-- Consulta 1: buscar por serie (índice + solo las columnas necesarias)
EXPLAIN
SELECT e.id, e.serie, e.modelo, e.estado, c.nombres AS cliente, m.nombre AS marca
FROM equipos e
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.serie = 'SN060AFC8A';

ANALYZE
SELECT e.id, e.serie, e.modelo, e.estado, c.nombres AS cliente, m.nombre AS marca
FROM equipos e
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.serie = 'SN060AFC8A';

-- Consulta 2: historial por DNI
EXPLAIN
SELECT e.id, e.serie, e.modelo, e.falla, e.estado, e.fecha_ingreso, m.nombre AS marca
FROM clientes c
INNER JOIN equipos e ON e.cliente_id = c.id
INNER JOIN marcas m  ON m.id = e.marca_id
WHERE c.dni = '52306682'
ORDER BY e.fecha_ingreso DESC;

-- Consulta 3: bandeja de equipos en reparación
EXPLAIN
SELECT e.id, e.serie, e.modelo, e.falla, e.fecha_ingreso, c.nombres AS cliente, m.nombre AS marca
FROM equipos e
INNER JOIN clientes c ON c.id = e.cliente_id
INNER JOIN marcas m   ON m.id = e.marca_id
WHERE e.estado = 'reparacion'
ORDER BY e.fecha_ingreso DESC
LIMIT 20;

-- Consulta 4: reporte de octubre con rango de fechas
EXPLAIN
SELECT m.nombre AS marca, COUNT(*) AS equipos, SUM(e.costo) AS total
FROM equipos e
INNER JOIN marcas m ON m.id = e.marca_id
WHERE e.fecha_ingreso >= '2026-10-01' AND e.fecha_ingreso < '2026-11-01'
GROUP BY m.nombre
ORDER BY equipos DESC;

SHOW INDEX FROM equipos;
