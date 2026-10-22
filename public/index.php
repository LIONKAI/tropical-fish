<?php
/**
 * Punto de entrada único del sistema (front controller).
 * Todas las peticiones pasan por aquí: sesión, enrutador y controladores.
 */

require dirname(__DIR__) . '/config/config.php';

// Autocargador: core/, app/models/, app/controllers/
spl_autoload_register(function (string $clase) {
    foreach ([CORE_PATH, APP_PATH . '/models', APP_PATH . '/controllers'] as $dir) {
        $archivo = "$dir/$clase.php";
        if (is_file($archivo)) {
            require $archivo;
            return;
        }
    }
});

Session::iniciar();
Session::verificar();

$router = new Router();

// Base del proyecto: funciona con vhost (tropical_fish.test) o con localhost/tropical_fish
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$base = str_ends_with($scriptDir, '/public') ? substr($scriptDir, 0, -7) : $scriptDir;
$router->setBase($base);

// ---------------------------------------------------------------
// Rutas
// ---------------------------------------------------------------

// Acceso
$router->get ('/login',  'AuthController@loginForm');
$router->post('/login',  'AuthController@login');
$router->get ('/logout', 'AuthController@logout');

// Panel principal
$router->get('/', 'DashboardController@index');

// Usuarios (admin)
$router->get ('/usuarios',              'UsuarioController@index');
$router->get ('/usuarios/crear',        'UsuarioController@crear');
$router->post('/usuarios/guardar',      'UsuarioController@guardar');
$router->get ('/usuarios/editar/{id}',  'UsuarioController@editar');
$router->post('/usuarios/actualizar/{id}', 'UsuarioController@actualizar');
$router->post('/usuarios/estado/{id}',  'UsuarioController@cambiarEstado');
$router->get ('/usuarios/sesiones',     'UsuarioController@sesiones');

// Categorías (admin)
$router->post('/categorias/guardar',       'ProductoController@guardarCategoria');
$router->post('/categorias/estado/{id}',   'ProductoController@estadoCategoria');

// Productos e importación
$router->get ('/productos',               'ProductoController@index');
$router->get ('/productos/crear',         'ProductoController@crear');
$router->post('/productos/guardar',       'ProductoController@guardar');
$router->get ('/productos/editar/{id}',   'ProductoController@editar');
$router->post('/productos/actualizar/{id}','ProductoController@actualizar');
$router->post('/productos/estado/{id}',   'ProductoController@cambiarEstado');
$router->get ('/productos/importar',      'ImportacionController@formulario');
$router->post('/productos/importar',      'ImportacionController@importar');
$router->get ('/productos/plantilla',     'ImportacionController@plantilla');
$router->get ('/productos/importaciones', 'ImportacionController@historial');
$router->get ('/api/productos/buscar',    'ProductoController@buscarJson');

// Proveedores (admin)
$router->get ('/proveedores',              'ProveedorController@index');
$router->get ('/proveedores/crear',        'ProveedorController@crear');
$router->post('/proveedores/guardar',      'ProveedorController@guardar');
$router->get ('/proveedores/editar/{id}',  'ProveedorController@editar');
$router->post('/proveedores/actualizar/{id}','ProveedorController@actualizar');
$router->post('/proveedores/estado/{id}',  'ProveedorController@cambiarEstado');
$router->get ('/proveedores/ver/{id}',     'ProveedorController@ver');

// Entradas de mercadería (admin)
$router->get ('/entradas',          'EntradaController@index');
$router->get ('/entradas/crear',    'EntradaController@crear');
$router->post('/entradas/guardar',  'EntradaController@guardar');
$router->get ('/entradas/ver/{id}', 'EntradaController@ver');

// Clientes
$router->get ('/clientes',            'ClienteController@index');
$router->post('/clientes/guardar',    'ClienteController@guardar');
$router->get ('/api/clientes/buscar', 'ClienteController@buscarJson');

// Ventas
$router->get ('/ventas',          'VentaController@index');
$router->get ('/ventas/crear',    'VentaController@crear');
$router->post('/ventas/guardar',  'VentaController@guardar');
$router->get ('/ventas/ver/{id}', 'VentaController@ver');

// Lotes de peces
$router->get ('/lotes',                    'LoteController@index');
$router->get ('/lotes/crear',              'LoteController@crear');
$router->post('/lotes/guardar',            'LoteController@guardar');
$router->get ('/lotes/ver/{id}',           'LoteController@ver');
$router->post('/lotes/{id}/tratamiento',   'LoteController@guardarTratamiento');
$router->post('/lotes/{id}/retiro',        'LoteController@guardarRetiro');

// Reportes (admin)
$router->get('/reportes',                    'ReporteController@index');
$router->get('/reportes/mas-vendidos',       'ReporteController@masVendidos');
$router->get('/reportes/stock-critico',      'ReporteController@stockCritico');
$router->get('/reportes/historial-ventas',   'ReporteController@historialVentas');
$router->get('/reportes/retiros-lote',       'ReporteController@retirosLote');
$router->get('/reportes/control-especial',   'ReporteController@controlEspecial');

try {
    $router->dispatch();
} catch (Throwable $e) {
    // Registrar el error real (visible en los logs del servidor/Render)
    error_log('[TropicalFish] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if (APP_DEBUG) {
        echo '<pre style="padding:20px">' . htmlspecialchars((string) $e) . '</pre>';
    } else {
        $base = htmlspecialchars(rtrim($router->url(''), '/') ?: '/');
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Error — Tropical Fish</title></head><body style="font-family:sans-serif;'
            . 'display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;'
            . 'background:#04182E;color:#fff;text-align:center"><div>'
            . '<h1 style="font-size:3rem;margin:0">Error interno</h1>'
            . '<p>Ocurrió un problema al procesar su solicitud. Intente de nuevo.</p>'
            . '<a href="' . $base . '/" style="color:#7FD4FF">Volver al inicio</a>'
            . '</div></body></html>';
    }
}
