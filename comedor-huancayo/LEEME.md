# Comedor Huancayo

Aplicación web para registrar raciones, beneficiarios e insumos de comedores populares de Huancayo, Junín.
Evaluación final de Programación Web, Universidad Continental. Autor: Kevin Roosevelt Quicaño Condori.

Hecha con **Laravel 13** (PHP 8.3), **MariaDB 11.4** y HTML, CSS y JavaScript propios.

Versión publicada, con datos inventados: https://petulap.store/tareas/comedor/

## Encender en una computadora

Necesitas PHP 8.3, Composer y MariaDB con una base vacía llamada `comedor`.

1. `composer install`
2. Copia `.env.example` como `.env` y completa los datos de tu base.
3. `php artisan key:generate`
4. `php artisan migrate --seed`
5. `php artisan serve`

## Cuentas de demostración

Están en `database/seeders/DatabaseSeeder.php`. Las personas, los DNI y las cantidades son inventados.
Cambia las claves antes de usar el sistema con datos reales.

## Dónde está cada parte (MVC)

| Parte | Carpeta |
|---|---|
| Modelos | `app/Models` |
| Vistas | `resources/views`, `public/css`, `public/js` |
| Controladores | `app/Http/Controllers` |
| Rutas y permisos | `routes/web.php`, `app/Providers/AppServiceProvider.php` |
| Seguridad | `app/Http/Middleware` |
| Tablas | `database/migrations`, `database/sql/comedor.sql` |
| Pruebas | `tests/Feature` |

## Pruebas

`php artisan test` ejecuta 18 pruebas sobre ingreso, permisos, registros, reglas de las raciones, stock y seguridad.

## Licencia

Código propio bajo licencia MIT. Laravel también es MIT.
