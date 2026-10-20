<?php
// Parámetros de conexión a la base de datos.
// Por defecto: Laragon local (root sin contraseña).
// En despliegue (Render u otro hosting) se toman de variables de entorno
// DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.

return [
    'host'     => getenv('DB_HOST') ?: '127.0.0.1',
    'port'     => getenv('DB_PORT') ?: '3306',
    'database' => getenv('DB_NAME') ?: 'tropical_fish_db',
    'usuario'  => getenv('DB_USER') ?: 'root',
    'clave'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'charset'  => 'utf8mb4',
    // Ruta al certificado CA del servidor MySQL (Aiven requiere SSL).
    // Vacío = conexión sin SSL (Laragon local).
    'ssl_ca'   => getenv('DB_SSL_CA') ?: '',
];
