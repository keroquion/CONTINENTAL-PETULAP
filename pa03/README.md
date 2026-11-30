# PA03 · Optimización de consultas en Petulap

**Programación Web (NRC 39410) · Universidad Continental**
Estudiante: Kevin Quicaño Condori · Docente: Mg. Christian Alonso Vega Cervantes

Aplicación web con CRUD de los equipos (laptops) que entran al taller de Petulap y una página que mide sus consultas antes y después de optimizarlas.

- **Aplicación publicada:** https://petulap.store/tareas/pa03/
- **Análisis de consultas en vivo:** https://petulap.store/tareas/pa03/consultas.php

## Tecnologías

| Capa | Herramienta |
|---|---|
| Presentación | HTML5, Bootstrap 5, JavaScript (Fetch API) |
| Lógica | PHP 8.3 con PDO y sentencias preparadas |
| Datos | MariaDB 11.4 (compatible con MySQL) en hosting compartido |

El docente permitió usar un hosting propio en lugar de Docker; la base vive en el mismo servidor y sus datos no se pierden al reiniciar.

## Base de datos: 3 tablas relacionadas

```
marcas (12)  1 ───< equipos (10 000) >─── 1  clientes (3 000)
```

- `equipos.marca_id` → `marcas.id`
- `equipos.cliente_id` → `clientes.id`

## Carpetas

```
pa03/
├── app/                 código que se publica en el hosting
│   ├── index.html       CRUD (listar, registrar, editar, eliminar)
│   ├── js/app.js        llamadas a la API con fetch
│   ├── api.php          API JSON del CRUD
│   ├── consultas.php    EXPLAIN / ANALYZE antes y después
│   ├── conexion.php     conexión PDO (lee los datos de acceso de un .ini privado)
│   └── db.ini.ejemplo
├── sql/
│   ├── 01_esquema.sql            tablas (primera versión, solo llaves primarias)
│   ├── 02_datos.sql              datos de prueba
│   ├── 03_optimizacion.sql       índices y llaves foráneas
│   ├── 04_medicion_antes.sql     EXPLAIN/ANALYZE antes de optimizar
│   └── 05_medicion_despues.sql   EXPLAIN/ANALYZE después
├── evidencias/          salida real de la consola de MariaDB
└── nosql/mongo_optimizacion.js   la misma idea en MongoDB
```

## Cómo instalarlo

1. Crear una base MySQL/MariaDB vacía y un usuario con permisos solo sobre ella.
2. Ejecutar en orden:
   ```bash
   mariadb nombre_bd < sql/01_esquema.sql
   mariadb nombre_bd < sql/02_datos.sql
   mariadb -t -vvv nombre_bd < sql/04_medicion_antes.sql   # medir el antes
   mariadb nombre_bd < sql/03_optimizacion.sql
   mariadb -t -vvv nombre_bd < sql/05_medicion_despues.sql # medir el después
   ```
3. Copiar `app/db.ini.ejemplo` como `db.ini` **fuera** de la carpeta pública (por defecto `~/pa03_privado/db.ini`, tres carpetas arriba de `app/`) o indicar su ruta con la variable de entorno `PA03_DB_INI`.
4. Subir el contenido de `app/` al servidor web con PHP 8.

En local también funciona con `php -S localhost:8000 -t app` si se define `PA03_DB_INI`.

## Para probar

- DNI de cliente que existe: `52306682`
- Serie de un equipo: `SN060AFC8A`

Los datos son inventados (nombres y DNI generados combinando listas).
