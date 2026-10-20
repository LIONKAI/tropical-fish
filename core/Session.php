<?php

/**
 * Session — Gestión segura de sesiones (RNF-08).
 * Regenera el ID al autenticar, controla inactividad y
 * registra las sesiones activas en la tabla `sesiones`.
 */
class Session
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('TFSESSID');
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => $https,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    /** Registra al usuario autenticado y crea la fila en `sesiones`. */
    public static function autenticar(array $usuario): void
    {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'     => $usuario['id'],
            'nombre' => $usuario['nombre'],
            'usuario'=> $usuario['usuario'],
            'rol'    => $usuario['rol'],
        ];
        self::registrarSesion();
    }

    /** Crea/actualiza la fila de la sesión actual en la base de datos. */
    public static function registrarSesion(): void
    {
        $pdo = Conexion::get();
        $sql = "INSERT INTO sesiones (id, usuario_id, ip, ultima_actividad)
                VALUES (:id, :uid, :ip, NOW())
                ON DUPLICATE KEY UPDATE ultima_actividad = NOW(), ip = :ip2";
        $pdo->prepare($sql)->execute([
            ':id'  => session_id(),
            ':uid' => $_SESSION['usuario']['id'],
            ':ip'  => $_SERVER['REMOTE_ADDR'] ?? null,
            ':ip2' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    public static function usuario(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }

    public static function autenticado(): bool
    {
        return isset($_SESSION['usuario']);
    }

    public static function esAdmin(): bool
    {
        return ($_SESSION['usuario']['rol'] ?? null) === 'administrador';
    }

    /** Verifica sesión activa y tiempo de inactividad. */
    public static function verificar(): void
    {
        if (!self::autenticado()) {
            return;
        }
        $ahora = time();
        if (isset($_SESSION['ultima_actividad']) &&
            ($ahora - $_SESSION['ultima_actividad']) > SESSION_LIFETIME) {
            self::destruir();
            return;
        }
        $_SESSION['ultima_actividad'] = $ahora;
    }

    public static function destruir(): void
    {
        if (self::autenticado()) {
            try {
                Conexion::get()
                    ->prepare("DELETE FROM sesiones WHERE id = :id")
                    ->execute([':id' => session_id()]);
            } catch (Throwable $e) {
                // La sesión se destruye igual aunque falle el registro
            }
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Mensajes flash (se muestran una sola vez). */
    public static function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    public static function obtenerFlash(): array
    {
        $f = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $f;
    }
}
