<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntradaController;
use App\Http\Controllers\ImportacionController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

// Autenticación y recuperación de clave (CDU-01, RF-20, mockups págs. 1-2)
Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/recuperar-clave', [AuthController::class, 'recuperarForm']);
Route::post('/recuperar-clave', [AuthController::class, 'recuperar']);
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/logout', [AuthController::class, 'logout']);

// Rutas protegidas: requieren sesión activa (RF-20, RNF-07)
Route::middleware(['auth', 'sesion.db'])->group(function () {

    Route::get('/', [DashboardController::class, 'index']);

    // Inventario (vendedor: solo consulta; admin: alta/edición/estado)
    Route::get('/productos', [ProductoController::class, 'index']);
    Route::get('/api/productos/buscar', [ProductoController::class, 'buscarJson']);
    Route::get('/api/clientes/buscar', [ClienteController::class, 'buscarJson']);

    // Clientes (RF-10): ambos roles registran/editan; estado y eliminar
    Route::get('/clientes', [ClienteController::class, 'index']);
    Route::post('/clientes/guardar', [ClienteController::class, 'guardar']);
    Route::post('/clientes/actualizar/{id}', [ClienteController::class, 'actualizar'])->whereNumber('id');
    Route::post('/clientes/estado/{id}', [ClienteController::class, 'cambiarEstado'])->whereNumber('id');
    Route::post('/clientes/eliminar/{id}', [ClienteController::class, 'eliminar'])->whereNumber('id');

    // Ventas (CDU-07, CDU-08): registro, detalle, anulación y líneas
    Route::get('/ventas', [VentaController::class, 'index']);
    Route::get('/ventas/crear', [VentaController::class, 'crear']);
    Route::post('/ventas/guardar', [VentaController::class, 'guardar']);
    Route::get('/ventas/ver/{id}', [VentaController::class, 'ver'])->whereNumber('id');
    Route::post('/ventas/anular/{id}', [VentaController::class, 'anular'])->whereNumber('id');
    Route::post('/ventas/{id}/linea/actualizar', [VentaController::class, 'actualizarLinea'])->whereNumber('id');
    Route::post('/ventas/{id}/linea/eliminar', [VentaController::class, 'eliminarLinea'])->whereNumber('id');

    // Lotes de peces (CDU-09 a CDU-11): retiros los hacen ambos roles
    Route::get('/lotes', [LoteController::class, 'index']);
    Route::get('/lotes/ver/{id}', [LoteController::class, 'ver'])->whereNumber('id');
    Route::post('/lotes/{id}/retiro', [LoteController::class, 'guardarRetiro'])->whereNumber('id');
    Route::post('/lotes/{id}/retiro/actualizar', [LoteController::class, 'actualizarRetiro'])->whereNumber('id');
    Route::post('/lotes/{id}/retiro/eliminar', [LoteController::class, 'eliminarRetiro'])->whereNumber('id');

    // ---- Solo administrador (HU-01, HU-02) ----
    Route::middleware('admin')->group(function () {

        // Productos y categorías
        Route::get('/productos/crear', [ProductoController::class, 'crear']);
        Route::post('/productos/guardar', [ProductoController::class, 'guardar']);
        Route::get('/productos/editar/{id}', [ProductoController::class, 'editar'])->whereNumber('id');
        Route::post('/productos/actualizar/{id}', [ProductoController::class, 'actualizar'])->whereNumber('id');
        Route::post('/productos/estado/{id}', [ProductoController::class, 'cambiarEstado'])->whereNumber('id');
        Route::post('/productos/eliminar/{id}', [ProductoController::class, 'eliminar'])->whereNumber('id');
        Route::post('/categorias/guardar', [ProductoController::class, 'guardarCategoria']);
        Route::post('/categorias/estado/{id}', [ProductoController::class, 'estadoCategoria'])->whereNumber('id');

        // Importación CSV de productos (CDU-04, RF-21, mockup pág. 7)
        Route::get('/importar', [ImportacionController::class, 'index']);
        Route::post('/importar', [ImportacionController::class, 'procesar']);
        Route::get('/importar/plantilla', [ImportacionController::class, 'plantilla']);

        // Proveedores (CDU-05, RF-04)
        Route::get('/proveedores', [ProveedorController::class, 'index']);
        Route::get('/proveedores/crear', [ProveedorController::class, 'crear']);
        Route::post('/proveedores/guardar', [ProveedorController::class, 'guardar']);
        Route::get('/proveedores/ver/{id}', [ProveedorController::class, 'ver'])->whereNumber('id');
        Route::get('/proveedores/editar/{id}', [ProveedorController::class, 'editar'])->whereNumber('id');
        Route::post('/proveedores/actualizar/{id}', [ProveedorController::class, 'actualizar'])->whereNumber('id');
        Route::post('/proveedores/estado/{id}', [ProveedorController::class, 'cambiarEstado'])->whereNumber('id');
        Route::post('/proveedores/eliminar/{id}', [ProveedorController::class, 'eliminar'])->whereNumber('id');

        // Entradas de mercadería (CDU-06, RF-06): anulación y líneas
        Route::get('/entradas', [EntradaController::class, 'index']);
        Route::get('/entradas/crear', [EntradaController::class, 'crear']);
        Route::post('/entradas/guardar', [EntradaController::class, 'guardar']);
        Route::get('/entradas/ver/{id}', [EntradaController::class, 'ver'])->whereNumber('id');
        Route::post('/entradas/anular/{id}', [EntradaController::class, 'anular'])->whereNumber('id');
        Route::post('/entradas/{id}/linea/actualizar', [EntradaController::class, 'actualizarLinea'])->whereNumber('id');
        Route::post('/entradas/{id}/linea/eliminar', [EntradaController::class, 'eliminarLinea'])->whereNumber('id');

        // Lotes: recepción, edición, estado y tratamientos (admin)
        Route::get('/lotes/crear', [LoteController::class, 'crear']);
        Route::post('/lotes/guardar', [LoteController::class, 'guardar']);
        Route::get('/lotes/editar/{id}', [LoteController::class, 'editar'])->whereNumber('id');
        Route::post('/lotes/actualizar/{id}', [LoteController::class, 'actualizar'])->whereNumber('id');
        Route::post('/lotes/estado/{id}', [LoteController::class, 'cambiarEstado'])->whereNumber('id');
        Route::post('/lotes/{id}/tratamiento', [LoteController::class, 'guardarTratamiento'])->whereNumber('id');

        // Usuarios (CDU-02, HU-02, mockup pág. 13)
        Route::get('/usuarios', [UsuarioController::class, 'index']);
        Route::get('/usuarios/crear', [UsuarioController::class, 'crear']);
        Route::post('/usuarios/guardar', [UsuarioController::class, 'guardar']);
        Route::get('/usuarios/editar/{id}', [UsuarioController::class, 'editar'])->whereNumber('id');
        Route::post('/usuarios/actualizar/{id}', [UsuarioController::class, 'actualizar'])->whereNumber('id');
        Route::post('/usuarios/estado/{id}', [UsuarioController::class, 'cambiarEstado'])->whereNumber('id');
        Route::post('/usuarios/eliminar/{id}', [UsuarioController::class, 'eliminar'])->whereNumber('id');
        Route::post('/usuarios/restablecer-clave/{id}', [UsuarioController::class, 'restablecerClave'])->whereNumber('id');
        Route::get('/usuarios/sesiones', [UsuarioController::class, 'sesiones']);
        Route::post('/usuarios/sesiones/cerrar', [UsuarioController::class, 'cerrarSesion']);

        // Reportes (CDU-12, mockups págs. 11-12)
        Route::get('/reportes', [ReporteController::class, 'index']);
        Route::get('/reportes/mas-vendidos', [ReporteController::class, 'masVendidos']);
        Route::get('/reportes/stock-critico', [ReporteController::class, 'stockCritico']);
        Route::get('/reportes/historial-ventas', [ReporteController::class, 'historialVentas']);
        Route::get('/reportes/retiros-lote', [ReporteController::class, 'retirosLotes']);
        Route::get('/reportes/control-especial', [ReporteController::class, 'controlEspecial']);
    });
});
