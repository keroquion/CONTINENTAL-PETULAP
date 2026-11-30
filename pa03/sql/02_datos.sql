-- PA03 - 02_datos.sql: datos de prueba
-- 12 marcas, 3 000 clientes y 10 000 equipos. Todo es inventado: los nombres,
-- DNI y teléfonos se arman combinando listas, no son personas reales.
-- Se usa una CTE recursiva para generar la secuencia 1..N (MariaDB 10.2+).
-- La CTE se detiene a las 1 000 vueltas por defecto, por eso se sube el límite.
-- (En MySQL 8 la variable se llama cte_max_recursion_depth.)

SET NAMES utf8mb4;
SET SESSION max_recursive_iterations = 20000;

INSERT INTO marcas (nombre, pais) VALUES
('HP','Estados Unidos'), ('Lenovo','China'), ('Dell','Estados Unidos'),
('Asus','Taiwán'), ('Acer','Taiwán'), ('Toshiba','Japón'),
('Apple','Estados Unidos'), ('MSI','Taiwán'), ('Samsung','Corea del Sur'),
('Huawei','China'), ('LG','Corea del Sur'), ('Gigabyte','Taiwán');

-- 3 000 clientes
INSERT INTO clientes (dni, nombres, telefono, distrito, creado_en)
WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < 3000)
SELECT
    LPAD(40000000 + i * 9973 % 39999999, 8, '0'),
    CONCAT(
        ELT(1 + i % 20, 'Luis','María','José','Rosa','Carlos','Ana','Jorge','Lucía','Miguel','Carmen',
                        'Pedro','Sofía','Juan','Elena','Diego','Paola','Raúl','Gloria','Andrés','Silvia'), ' ',
        ELT(1 + (i * 7) % 20, 'Quispe','Mamani','Flores','Huamán','Rojas','Sánchez','García','Torres','Ramos','Vargas',
                              'Chávez','Castillo','Mendoza','Díaz','Ruiz','Cruz','Gutiérrez','Salazar','Paredes','Cárdenas'), ' ',
        ELT(1 + (i * 13) % 20, 'López','Condori','Ccahuana','Pérez','Rivera','Medina','Aguilar','Silva','Soto','Reyes',
                               'Ortiz','Delgado','Navarro','Vega','Campos','Ríos','Herrera','Luna','Espinoza','Romero')),
    CONCAT('9', LPAD(i * 7919 % 100000000, 8, '0')),
    ELT(1 + (i * 3) % 10, 'Cercado de Lima','San Juan de Lurigancho','Los Olivos','Comas','Ate',
                          'Surco','San Martín de Porres','Miraflores','La Victoria','Chorrillos'),
    '2025-06-01' + INTERVAL (i * 11) % 520 DAY
FROM n;

-- 10 000 equipos. El modelo decide la marca, así no salen combinaciones raras.
INSERT INTO equipos (cliente_id, marca_id, serie, modelo, falla, estado, costo, fecha_ingreso)
WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < 10000),
base AS (SELECT i, 1 + (i * 7) % 24 AS m FROM n)
SELECT
    1 + (i * 37) % 3000,
    ELT(m, 1,1,1, 2,2,2, 3,3,3, 4,4, 5,5, 6, 7,7, 8, 9, 10, 11, 12, 1, 2, 3),
    CONCAT('SN', UPPER(SUBSTRING(MD5(i), 1, 8))),
    ELT(m, 'HP Pavilion 15','HP EliteBook 840','HP ProBook 450',
           'Lenovo ThinkPad T480','Lenovo IdeaPad 3','Lenovo Legion 5',
           'Dell Latitude 5490','Dell Inspiron 15','Dell Vostro 3500',
           'Asus VivoBook 15','Asus TUF Gaming F15',
           'Acer Aspire 5','Acer Nitro 5',
           'Toshiba Satellite L45',
           'Apple MacBook Air M1','Apple MacBook Pro 13',
           'MSI GF63 Thin',
           'Samsung Galaxy Book2',
           'Huawei MateBook D15',
           'LG Gram 14',
           'Gigabyte G5',
           'HP Victus 16','Lenovo ThinkPad E14','Dell XPS 13'),
    ELT(1 + (i * 3) % 12, 'No enciende','Pantalla rota','Teclado no responde','Batería no carga',
                          'Se calienta y se apaga','Lenta, necesita mantenimiento','Bisagra rota',
                          'Sin imagen','Puerto de carga dañado','Formateo e instalación de sistema',
                          'Derrame de líquido','Ventilador hace ruido'),
    -- la mayoría ya fue entregada; pocas siguen en el taller
    ELT(1 + (i * 17) % 20, 'entregado','entregado','entregado','entregado','entregado','entregado',
                           'entregado','entregado','entregado','entregado','entregado','entregado',
                           'listo','listo','reparacion','reparacion','diagnostico','diagnostico',
                           'recibido','reparacion'),
    60 + (i * 53) % 640,
    '2025-01-02 09:00:00' + INTERVAL (i * 131) % 690 DAY + INTERVAL (i * 7) % 600 MINUTE
FROM base;

ANALYZE TABLE marcas, clientes, equipos;
