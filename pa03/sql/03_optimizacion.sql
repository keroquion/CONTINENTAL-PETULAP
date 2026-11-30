-- PA03 - 03_optimizacion.sql
-- Se ejecuta DESPUÉS de medir las consultas con 04_medicion.sql (el "antes").
-- Cada índice responde a una consulta concreta de la aplicación.

-- 1) Llaves foráneas. Antes de crearlas pongo índices con nombre en las
--    columnas de unión; así el JOIN no tiene que recorrer toda la tabla
--    y la restricción reutiliza ese mismo índice.
CREATE INDEX idx_equipos_cliente ON equipos (cliente_id);
CREATE INDEX idx_equipos_marca   ON equipos (marca_id);

ALTER TABLE equipos
    ADD CONSTRAINT fk_equipos_cliente FOREIGN KEY (cliente_id) REFERENCES clientes (id),
    ADD CONSTRAINT fk_equipos_marca   FOREIGN KEY (marca_id)   REFERENCES marcas (id);

-- 2) Búsqueda de un equipo por número de serie (consulta 1).
CREATE INDEX idx_equipos_serie ON equipos (serie);

-- 3) Historial de un cliente por DNI (consulta 2). El DNI no se repite,
--    así que el índice es UNIQUE: además evita clientes duplicados.
CREATE UNIQUE INDEX uq_clientes_dni ON clientes (dni);

-- 4) Bandeja del taller: equipos de un estado, los más recientes primero
--    (consulta 3). Índice compuesto: primero el filtro, luego el orden.
CREATE INDEX idx_equipos_estado_fecha ON equipos (estado, fecha_ingreso);

-- 5) Reporte por rango de fechas (consulta 4).
CREATE INDEX idx_equipos_fecha ON equipos (fecha_ingreso);

-- 6) El nombre de la marca tampoco debe repetirse.
CREATE UNIQUE INDEX uq_marcas_nombre ON marcas (nombre);

ANALYZE TABLE marcas, clientes, equipos;

-- Para revisar lo creado:
-- SHOW INDEX FROM equipos;
-- SHOW INDEX FROM clientes;
