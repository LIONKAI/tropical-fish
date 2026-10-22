# Tropical Fish Acuario — Sistema de gestión

Sistema web de gestión de inventario, ventas y control de lotes de peces ornamentales.
Proyecto de grado — UNIFRANZ, Ingeniería de Sistemas (2026).

## Stack

- **PHP 8** orientado a objetos, patrón **MVC** propio (sin framework)
- **MySQL 8** (InnoDB) — 14 tablas, 8 triggers, 5 vistas
- **HTML5 + CSS3 + JavaScript** puros, diseño responsivo propio
- Servidor: **Apache** (Laragon) — funciona sin internet (servidor en el local)

## Cómo ejecutar

### Con Laragon (producción local)

1. Abrir Laragon → **Iniciar** (arranca Apache + MySQL).
2. Crear la base de datos (solo la primera vez):
   ```
   C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -u root < database\tropical_fish_db.sql
   ```
3. Entrar por cualquiera de estas URLs:
   - `http://tropical_fish.test/` (vhost automático de Laragon)
   - `http://localhost/tropical_fish/` (sin vhost)

### Sin Laragon (prueba rápida)

```
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe -S localhost:8080 _dev_server.php
```
→ `http://localhost:8080/`

Si MySQL no está corriendo, iniciarlo manualmente (datadir real es `mysql-8.4`):

```
C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe --datadir=C:\laragon\data\mysql-8.4 --console
```

## Credenciales iniciales

| Usuario | Contraseña | Rol |
|---------|-----------|-----|
| `admin` | `admin123` | administrador |

Cámbiala después del primer ingreso (Usuarios → Editar).

## Estructura (según documento de diseño)

```
/public          Punto de entrada único (index.php), css, js, img — único dir. expuesto
/app/controllers AuthController, UsuarioController, ProductoController, ProveedorController,
                 EntradaController, ImportacionController, VentaController, ClienteController,
                 LoteController, ReporteController, DashboardController
/app/models      Usuario, Categoria, Producto, Proveedor, EntradaMercaderia, LotePeces,
                 Tratamiento, RetiroLote, Cliente, Venta, Reporte
/app/views       Plantillas PHP por módulo + layout.php común
/core            Router, Controller, Model, Conexion (PDO), Session
/config          config.php (app) y database.php (credenciales MySQL)
/storage         importaciones/ (CSV subidos) y exportados/
/database        tropical_fish_db.sql (esquema + triggers + vistas + seed)
```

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
  registrar retiros de unidades de lotes, clientes.

## Pruebas

`_test_flujo.py` ejecuta una prueba integral del flujo completo
(login → proveedor → productos → lote → entrada → venta → retiro → reportes):

```
python _test_flujo.py   # requiere el servidor corriendo en :8080
```

## Acceso desde el teléfono

### Red local (mismo Wi-Fi)

El servidor de prueba escucha en toda la red:

```
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe -S 0.0.0.0:8080 _dev_server.php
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
APK listo en `android/build/tropical_fish.apk` (firmado con clave de
depuración). Para instalar:

- Copiar el APK al teléfono y abrirlo, o
- `adb install android\build\tropical_fish.apk`

Al abrirlo pide la **URL del servidor** (guardada en el teléfono; se puede
cambiar desde el menú "Cambiar servidor"). En el local:
`http://192.168.0.5:8080` — fuera: la URL de ngrok o Render.

Soporta subir archivos (importación CSV), descargas (exportación de
reportes) y navegación con el botón atrás. Para recompilar:

```
python android\build_apk.py
```

### Despliegue en Render

`Dockerfile` + `render.yaml` incluidos. Pasos:

1. **MySQL externo** — Render no tiene MySQL gestionado. Crear uno en
   Railway, Aiven u otro proveedor, importar `database/tropical_fish_db.sql`.
2. Subir el repo a GitHub.
3. En Render: **New → Blueprint** → conectar el repo (usa `render.yaml`)
   o **New → Web Service → Docker**.
4. Configurar variables de entorno: `DB_HOST`, `DB_PORT`, `DB_NAME`,
   `DB_USER`, `DB_PASS` (las lee `config/database.php`; en local sigue
   usando Laragon por defecto).
5. Render da URL `https://tropical-fish.onrender.com` — usarla en el APK.

Notas: el plan free de Render hiberna el servicio (la primera carga tarda
~50s) y el disco es efímero — los CSV de `storage/` se pierden al
reiniciar (los datos de la BD no se ven afectados).

## Notas

- El archivo `database/respaldo_esquema_anterior.sql` conserva la tabla
  `bajas_peces` de un prototipo anterior que existía en la BD (respaldo).
- Reportes se exportan a CSV (compatible con Excel, con BOM UTF-8) e imprimen
  con `window.print()` (guardar como PDF desde el diálogo del navegador).
- `_dev_server.php` y `_test_flujo.py` son solo de desarrollo/prueba;
  en producción usar Apache (Laragon o el Dockerfile).
