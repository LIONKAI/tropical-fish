<?php

/**
 * AuthController — Inicio/cierre de sesión (RF-20, RNF-07, RNF-08).
 * CDU-01: verifica credenciales, bloquea tras intentos fallidos,
 * crea la sesión y registra el acceso.
 */
class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Session::autenticado()) {
            $this->redirigir('');
        }
        $this->render('auth/login', ['titulo' => 'Iniciar sesión'], false);
    }

    public function login(): void
    {
        $usuario = $this->post('usuario', '');
        $clave   = $this->post('clave', '');

        // Bloqueo temporal tras varios intentos fallidos (CDU-01, flujo alternativo)
        $intentos = $_SESSION['login_intentos'] ?? 0;
        $bloqueadoHasta = $_SESSION['login_bloqueado'] ?? 0;
        if ($bloqueadoHasta > time()) {
            $espera = ceil(($bloqueadoHasta - time()) / 60);
            Session::flash('error', "Demasiados intentos fallidos. Espere $espera minuto(s) e intente de nuevo.");
            $this->redirigir('login');
        }

        $modelo = new Usuario();
        $u = $modelo->buscarPorUsuario($usuario);

        if (!$u || !$u['activo'] || !password_verify($clave, $u['clave_hash'])) {
            $_SESSION['login_intentos'] = $intentos + 1;
            if ($_SESSION['login_intentos'] >= LOGIN_MAX_INTENTOS) {
                $_SESSION['login_bloqueado'] = time() + LOGIN_BLOQUEO_SEGUNDOS;
                $_SESSION['login_intentos'] = 0;
            }
            Session::flash('error', 'Usuario o contraseña incorrectos.');
            $this->redirigir('login');
        }

        unset($_SESSION['login_intentos'], $_SESSION['login_bloqueado']);
        Session::autenticar($u);
        $modelo->marcarAcceso($u['id']);
        Session::flash('ok', 'Bienvenido/a, ' . $u['nombre'] . '.');
        $this->redirigir('');
    }

    public function logout(): void
    {
        Session::destruir();
        Session::iniciar();
        Session::flash('ok', 'Sesión cerrada correctamente.');
        $this->redirigir('login');
    }
}
