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

// Autenticación (CDU-01, RF-20)
Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

// Rutas protegidas: requieren sesión activa (RF-20, RNF-07)
Route::middleware(['auth', 'sesion.db'])->group(function () {

    Route::get('/', [DashboardController::class, 'index']);

    // Inventario (vendedor: solo consulta; admin: alta/edición/estado)
    Route::get('/productos', [ProductoController::class, 'index']);
    Route::get('/api/productos/buscar', [ProductoController::class, 'buscarJson']);
    Route::get('/api/clientes/buscar', [ClienteController::class, 'buscarJson']);

    // Clientes (RF-10)
    Route::get('/clientes', [ClienteController::class, 'index']);
    Route::post('/clientes/guardar', [ClienteController::class, 'guardar']);

    // Ventas (CDU-07, CDU-08)
    Route::get('/ventas', [VentaController::class, 'index']);
    Route::get('/ventas/crear', [VentaController::class, 'crear']);
    Route::post('/ventas/guardar', [VentaController::class, 'guardar']);
    Route::get('/ventas/ver/{id}', [VentaController::class, 'ver'])->whereNumber('id');

    // Lotes de peces (CDU-09 a CDU-11)
    Route::get('/lotes', [LoteController::class, 'index']);
    Route::get('/lotes/ver/{id}', [LoteController::class, 'ver'])->whereNumber('id');
    Route::post('/lotes/{id}/retiro', [LoteController::class, 'guardarRetiro'])->whereNumber('id');

    // ---- Solo administrador (HU-01, HU-02) ----
    Route::middleware('admin')->group(function () {

        // Productos y categorías
        Route::get('/productos/crear', [ProductoController::class, 'crear']);
        Route::post('/productos/guardar', [ProductoController::class, 'guardar']);
        Route::get('/productos/editar/{id}', [ProductoController::class, 'editar'])->whereNumber('id');
        Route::post('/productos/actualizar/{id}', [ProductoController::class, 'actualizar'])->whereNumber('id');
        Route::post('/productos/estado/{id}', [ProductoController::class, 'cambiarEstado'])->whereNumber('id');
        Route::post('/categorias/guardar', [ProductoController::class, 'guardarCategoria']);
        Route::post('/categorias/estado/{id}', [ProductoController::class, 'estadoCategoria'])->whereNumber('id');

        // Importación CSV de productos (CDU-04, RF-03)
        Route::get('/productos/importar', [ImportacionController::class, 'formulario']);
        Route::post('/productos/importar', [ImportacionController::class, 'importar']);
        Route::get('/productos/importaciones', [ImportacionController::class, 'historial']);
        Route::get('/productos/plantilla', [ImportacionController::class, 'plantilla']);

        // Proveedores (CDU-05, RF-04)
        Route::get('/proveedores', [ProveedorController::class, 'index']);
        Route::get('/proveedores/crear', [ProveedorController::class, 'crear']);
        Route::post('/proveedores/guardar', [ProveedorController::class, 'guardar']);
        Route::get('/proveedores/ver/{id}', [ProveedorController::class, 'ver'])->whereNumber('id');
        Route::get('/proveedores/editar/{id}', [ProveedorController::class, 'editar'])->whereNumber('id');
        Route::post('/proveedores/actualizar/{id}', [ProveedorController::class, 'actualizar'])->whereNumber('id');
        Route::post('/proveedores/estado/{id}', [ProveedorController::class, 'cambiarEstado'])->whereNumber('id');

        // Entradas de mercadería (CDU-06, RF-06)
        Route::get('/entradas', [EntradaController::class, 'index']);
        Route::get('/entradas/crear', [EntradaController::class, 'crear']);
        Route::post('/entradas/guardar', [EntradaController::class, 'guardar']);
        Route::get('/entradas/ver/{id}', [EntradaController::class, 'ver'])->whereNumber('id');

        // Lotes: recepción y tratamientos (admin)
        Route::get('/lotes/crear', [LoteController::class, 'crear']);
        Route::post('/lotes/guardar', [LoteController::class, 'guardar']);
        Route::post('/lotes/{id}/tratamiento', [LoteController::class, 'guardarTratamiento'])->whereNumber('id');

        // Usuarios (CDU-02, HU-02)
        Route::get('/usuarios', [UsuarioController::class, 'index']);
        Route::get('/usuarios/crear', [UsuarioController::class, 'crear']);
        Route::post('/usuarios/guardar', [UsuarioController::class, 'guardar']);
        Route::get('/usuarios/editar/{id}', [UsuarioController::class, 'editar'])->whereNumber('id');
        Route::post('/usuarios/actualizar/{id}', [UsuarioController::class, 'actualizar'])->whereNumber('id');
        Route::post('/usuarios/estado/{id}', [UsuarioController::class, 'cambiarEstado'])->whereNumber('id');
        Route::get('/usuarios/sesiones', [UsuarioController::class, 'sesiones']);

        // Reportes (CDU-12)
        Route::get('/reportes', [ReporteController::class, 'index']);
        Route::get('/reportes/mas-vendidos', [ReporteController::class, 'masVendidos']);
        Route::get('/reportes/stock-critico', [ReporteController::class, 'stockCritico']);
        Route::get('/reportes/historial-ventas', [ReporteController::class, 'historialVentas']);
        Route::get('/reportes/retiros-lote', [ReporteController::class, 'retirosLote']);
        Route::get('/reportes/control-especial', [ReporteController::class, 'controlEspecial']);
    });
});
