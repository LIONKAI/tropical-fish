<?php
// Configuración general de la aplicación

define('APP_NAME', 'Tropical Fish Acuario');
define('APP_VERSION', '1.0.0');

// Zona horaria de Bolivia
date_default_timezone_set('America/La_Paz');

// Rutas del proyecto
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CORE_PATH', ROOT_PATH . '/core');
define('STORAGE_PATH', ROOT_PATH . '/storage');

// Sesión: tiempo de inactividad en segundos (30 minutos)
define('SESSION_LIFETIME', 1800);

// Intentos de inicio de sesión antes del bloqueo temporal
define('LOGIN_MAX_INTENTOS', 5);
define('LOGIN_BLOQUEO_SEGUNDOS', 300); // 5 minutos

// Errores: se muestran solo en desarrollo (APP_DEBUG=1)
define('APP_DEBUG', getenv('APP_DEBUG') === '1');
ini_set('display_errors', APP_DEBUG ? '1' : '0');
error_reporting(E_ALL);
