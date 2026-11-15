# Tropical Fish Acuario

Sistema web de gestión para acuario de peces ornamentales: inventario, ventas,
proveedores, lotes de peces (con parámetros de agua), tratamientos, retiros,
reportes y usuarios. Proyecto de grado — UNIFRANZ, Ingeniería de Sistemas (2026).

## Stack

- **Laravel 13** sobre PHP 8.3+ (routing, middleware, Blade, Eloquent)
- **MySQL 8** con triggers y vistas que implementan las reglas de negocio
- **HTML/CSS/JS puros**, diseño responsivo propio, PWA instalable
- App Android WebView en `android/` (compilable sin Gradle)

## Inicio rápido

```bash
composer install
cp .env.example .env          # configurar DB_*
php artisan key:generate
# crear la BD:
mysql -u root < database/tropical_fish_db.sql
php artisan serve --host=0.0.0.0 --port=8080
```

Login inicial: `admin` / `Admin2026*` (cambiar después del primer ingreso).
Usuario vendedor de prueba: `vendedor` / `Venta2026*`.

Con Laragon/Apache basta abrir `http://tropical_fish.test/` — el `.htaccess`
raíz redirige a `public/`.

## Documentación

Ver `AGENTS.md` para la guía completa: estructura, roles, triggers, PWA/APK,
despliegue en Render y acceso desde el teléfono.
