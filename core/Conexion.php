<?php

/**
 * Conexion — Singleton de conexión PDO a MySQL.
 * Todas las consultas usan sentencias preparadas.
 */
class Conexion
{
    private static ?PDO $instancia = null;

    public static function get(): PDO
    {
        if (self::$instancia === null) {
            $cfg = require ROOT_PATH . '/config/database.php';
            $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['database']};charset={$cfg['charset']}";
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            // SSL explícito solo si el CA existe (Aiven y otros requieren
            // SSL; mysqlnd lo negocia solo, pero si se da un CA se usa).
            if (!empty($cfg['ssl_ca']) && file_exists($cfg['ssl_ca'])) {
                $opciones[PDO::MYSQL_ATTR_SSL_CA] = $cfg['ssl_ca'];
                $opciones[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }
            self::$instancia = new PDO($dsn, $cfg['usuario'], $cfg['clave'], $opciones);
        }
        return self::$instancia;
    }
}
