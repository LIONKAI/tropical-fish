# Tropical Fish Acuario — Sistema de gestión

Sistema web de gestión de inventario, ventas y control de lotes de peces ornamentales.
Proyecto de grado — UNIFRANZ, Ingeniería de Sistemas (2026).

## Stack

- **Laravel 13** (PHP 8.3+) — routing, middleware, Blade, Eloquent, validación, CSRF
- **MySQL 8** (InnoDB) — 14 tablas, 8 triggers, 5 vistas (esquema en `database/tropical_fish_db.sql`)
- **HTML5 + CSS3 + JavaScript** puros, diseño responsivo propio (sin frameworks CSS ni CDNs)
- Servidor local: **Apache** (Laragon) o `php artisan serve` — funciona sin internet

## Cómo ejecutar

### Con Laragon (producción local)

1. Abrir Laragon → **Iniciar** (arranca Apache + MySQL).
2. Crear la base de datos (solo la primera vez):
   ```
   C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -u root < database\tropical_fish_db.sql
   ```
3. Configurar `.env` (ya viene listo para Laragon: `DB_HOST=127.0.0.1`,
   `DB_DATABASE=tropical_fish_db`, `DB_USERNAME=root`, `DB_PASSWORD=` vacío).
4. Entrar por cualquiera de estas URLs:
   - `http://tropical_fish.test/` (vhost automático de Laragon; el `.htaccess`
     de la raíz redirige a `public/`)
   - `http://localhost/tropical_fish/`

### Sin Apache (desarrollo rápido)

```
php artisan serve --host=0.0.0.0 --port=8080
```
→ `http://localhost:8080/` (o la IP del equipo para el teléfono).

**Importante — PHP 8.3:** Laravel 13 requiere PHP ≥ 8.3. El `php` del PATH
del sistema puede ser otro (XAMPP 8.2); usar la terminal de Laragon
(botón *Terminal*) o el binario completo:

```
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe artisan serve --host=0.0.0.0 --port=8080
```

### Dependencias

`vendor/` ya está instalado. Si falta: `composer install` con PHP 8.3:

```
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe C:\composer\composer.phar install
```

## Credenciales iniciales

| Usuario | Contraseña | Rol |
|---------|-----------|-----|
| `admin` | `admin123` | administrador |

Cámbiala después del primer ingreso (Usuarios → Editar).

## Estructura

```
/public          Document root (index.php, .htaccess, css, js, img, manifest, sw.js)
/app/Http/Controllers  AuthController, DashboardController, UsuarioController,
                       ProductoController, ProveedorController, EntradaController,
                       ImportacionController, VentaController, ClienteController,
                       LoteController, ReporteController
/app/Http/Middleware   RequiereAdministrador (rol admin), RegistrarSesionDb
                       (bitácora de sesiones en la tabla `sesiones`)
/app/Models      Usuario, Categoria, Producto, Proveedor, EntradaMercaderia,
                 LotePeces, Tratamiento, RetiroLote, Cliente, Venta, Reporte
/resources/views       Layouts + vistas Blade por módulo (@csrf en formularios)
/routes/web.php        Todas las rutas; grupos `auth`, `sesion.db` y `admin`
/config          Configuración Laravel (app, database, auth, session…)
/database        tropical_fish_db.sql (esquema + triggers + vistas + seed) y seeders
/storage         importaciones CSV (app/importaciones), sesiones, logs, caché
/android         App Android WebView (compilable sin Gradle: build_apk.py)
```

## Autenticación

- Guard `web` de Laravel sobre el modelo `App\Models\Usuario` (tabla `usuarios`).
- La columna de contraseña es `clave_hash` (`getAuthPasswordName()`).
- Middleware `auth` protege todo; `admin` limita módulos de administrador.
- `RegistrarSesionDb` registra la actividad en la tabla `sesiones`
  (visible en Usuarios → Sesiones).
- Timeout de sesión: `SESSION_LIFETIME` en `.env` (30 min por defecto).

## Reglas de negocio implementadas en triggers (BD)

- Los peces **no** entran por "entradas de mercadería" (solo como lote) — `trg_dent_bi`
- Entrada de mercadería suma stock y actualiza precio de compra — `trg_dent_ai`
- Solo productos de categoría "por lotes" reciben lote — `trg_lote_bi`
- Lote suma `cantidad_inicial` al stock — `trg_lote_ai`
- Retiro valida disponibles del lote y stock — `trg_retiro_bi` / `trg_retiro_ai`
- Venta verifica stock y descuenta en transacción — `trg_detventa_bi` / `trg_detventa_ai`

## Roles

- **Administrador**: todo (usuarios, productos, proveedores, entradas, lotes,
  tratamientos, reportes, importación CSV).
- **Vendedor**: login, consultar inventario, registrar ventas e historial,
  registrar retiros de unidades de lotes, clientes. (Las rutas de administrador
  devuelven 403.)

## MySQL local apagado

Si el servidor MySQL de Laragon no está corriendo:

```
C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe --datadir=C:\laragon\data\mysql-8.4
```

## Pruebas

`_test_flujo.py` ejecuta una prueba integral del flujo completo
(login → proveedor → productos → lote → entrada → venta → retiro → reportes):

```
python _test_flujo.py   # requiere el servidor corriendo en :8080
```

## Acceso desde el teléfono

### Red local (mismo Wi-Fi)

```
php artisan serve --host=0.0.0.0 --port=8080
```

Desde el teléfono: `http://192.168.0.5:8080/` (IP del equipo por Wi-Fi).

Si Windows bloquea la conexión, abrir el firewall (terminal **como administrador**):

```
netsh advfirewall firewall add rule name="TropicalFish 8080" dir=in action=allow protocol=TCP localport=8080
```

### Túnel seguro (fuera del local, RNF-11)

ngrok viene con Laragon (`C:\laragon\bin\ngrok.exe`). Requiere una cuenta
gratuita y su authtoken:

```
C:\laragon\bin\ngrok.exe config add-authtoken <TU_TOKEN>
C:\laragon\bin\ngrok.exe http 8080
```

ngrok muestra una URL `https://xxxx.ngrok-free.app` — esa es la URL pública
con HTTPS. Úsala en el teléfono o como URL del APK.

### PWA (instalable desde Chrome)

El sistema es una PWA: `public/manifest.json`, `public/sw.js` e iconos
`public/img/icon-192.png` y `icon-512.png`. En Chrome del teléfono:
menú → **"Agregar a pantalla de inicio"** / **"Instalar app"**.

### App Android (APK WebView)

Proyecto en `android/` compilado sin Gradle (aapt2 + javac + d8 + apksigner).
Para instalar: copiar el APK al teléfono o `adb install android\build\tropical_fish.apk`.
Al abrirlo pide la **URL del servidor**. Para recompilar: `python android\build_apk.py`.

### Despliegue en Render

`Dockerfile` (multi-etapa: Composer + php:8.3-apache, docroot en `public/`)
+ `render.yaml` incluidos. Pasos:

1. **MySQL externo** — Render no tiene MySQL gestionado. Usar Aiven u otro
   proveedor, importar `database/tropical_fish_db.sql`.
2. Subir el repo a GitHub.
3. En Render: **New → Blueprint** → conectar el repo (usa `render.yaml`)
   o **New → Web Service → Docker**.
4. Variables de entorno: las del `render.yaml`, con `APP_KEY`
   (generar con `php artisan key:generate --show`), `DB_HOST`, `DB_PORT`,
   `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
5. Render da URL `https://tropical-fish.onrender.com` — usarla en el APK.

Notas: el plan free de Render hiberna el servicio (la primera carga tarda
~50s) y el disco es efímero — los CSV de `storage/app/importaciones` se
pierden al reiniciar (los datos de la BD no se ven afectados).

## Notas

- El esquema de BD **no** se migra con `php artisan migrate`: es fijo y viene
  del archivo SQL (los triggers son parte de las reglas de negocio).
- Reportes se exportan a CSV (`?exportar=csv`, con BOM UTF-8 y `;`) e imprimen
  con `window.print()`.
- Formateo de código: `vendor/bin/pint --dirty` (o `vendor/bin/pint app routes`).
</content>
