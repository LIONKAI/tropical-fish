<?php

/**
 * Controller — Controlador base.
 * Renderiza vistas dentro del layout común y ofrece
 * helpers de redirección, autenticación y validación de rol.
 */
class Controller
{
    public function __construct(protected Router $router)
    {
    }

    /** Renderiza una vista dentro del layout principal. */
    protected function render(string $vista, array $datos = [], bool $conLayout = true): void
    {
        extract($datos);
        $url = fn(string $r = '') => $this->router->url($r);

        if ($conLayout) {
            $vistaRuta = APP_PATH . "/views/$vista.php";
            require APP_PATH . '/views/layout.php';
        } else {
            require APP_PATH . "/views/$vista.php";
        }
    }

    protected function redirigir(string $ruta): void
    {
        header('Location: ' . $this->router->url($ruta));
        exit;
    }

    /** Exige sesión activa; de lo contrario redirige al login (RF-20). */
    protected function requiereAuth(): void
    {
        if (!Session::autenticado()) {
            $this->redirigir('login');
        }
    }

    /** Exige rol administrador; el vendedor recibe error 403. */
    protected function requiereAdmin(): void
    {
        $this->requiereAuth();
        if (!Session::esAdmin()) {
            http_response_code(403);
            $this->render('errores/403', ['titulo' => 'Acceso restringido']);
            exit;
        }
    }

    /** Valor POST saneado a UTF-8 válido. */
    protected function post(string $campo, $porDefecto = null)
    {
        $v = $_POST[$campo] ?? $porDefecto;
        if (!is_string($v)) {
            return $v;
        }
        return trim(mb_convert_encoding($v, 'UTF-8', 'UTF-8'));
    }

    /** Convierte el mensaje de un error de BD a texto claro en español (RNF-04). */
    protected function mensajeError(Throwable $e): string
    {
        $msg = $e->getMessage();
        // Los SIGNAL de los triggers ya vienen en español claro
        if (preg_match('/SQLSTATE\[45000\].*?:\s*\d+\s*(.+)$/s', $msg, $m)) {
            return trim($m[1]);
        }
        if (str_contains($msg, 'Duplicate entry')) {
            return 'Ya existe un registro con ese dato único (por ejemplo, el código o el nombre de usuario).';
        }
        if (str_contains($msg, 'foreign key constraint fails')) {
            // 1452: referencia a un registro inexistente; 1451: hay dependientes
            if (str_contains($msg, '1452')) {
                return 'Uno de los datos seleccionados ya no existe. Vuelva a cargar la página e intente de nuevo.';
            }
            return 'No se puede eliminar porque otros registros dependen de este dato.';
        }
        return 'Ocurrió un error al procesar la operación. Intente de nuevo.';
    }
}
