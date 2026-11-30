-- PA03 - Petulap: recepción de laptops
-- 01_esquema.sql: crea las 3 tablas (MariaDB 11 / MySQL 8)
--
-- Esta es la PRIMERA versión del esquema, tal como la hice al inicio:
-- cada tabla tiene su llave primaria y nada más. Las llaves foráneas y los
-- índices se agregan en 03_optimizacion.sql, después de medir el "antes".

SET NAMES utf8mb4;

DROP TABLE IF EXISTS equipos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS marcas;

CREATE TABLE marcas (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre  VARCHAR(40) NOT NULL,
    pais    VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE clientes (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dni        CHAR(8)      NOT NULL,
    nombres    VARCHAR(80)  NOT NULL,
    telefono   VARCHAR(15)  NOT NULL,
    distrito   VARCHAR(40)  NOT NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla principal: cada fila es una laptop que entró al taller.
CREATE TABLE equipos (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id     INT UNSIGNED  NOT NULL,   -- apunta a clientes.id
    marca_id       INT UNSIGNED  NOT NULL,   -- apunta a marcas.id
    serie          VARCHAR(20)   NOT NULL,
    modelo         VARCHAR(60)   NOT NULL,
    falla          VARCHAR(120)  NOT NULL,
    estado         ENUM('recibido','diagnostico','reparacion','listo','entregado') NOT NULL DEFAULT 'recibido',
    costo          DECIMAL(8,2)  NOT NULL DEFAULT 0,
    fecha_ingreso  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
