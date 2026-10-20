<?php

/**
 * Router — Enrutador central.
 * Recibe cada petición, la compara con las rutas registradas
 * (GET/POST con parámetros {id}) y la deriva al controlador.
 */
class Router
{
    private array $rutas = [];
    private string $base = '';

    public function setBase(string $base): void
    {
        $this->base = rtrim($base, '/');
    }

    public function base(): string
    {
        return $this->base;
    }

    public function get(string $patron, string $accion): void
    {
        $this->rutas['GET'][$patron] = $accion;
    }

    public function post(string $patron, string $accion): void
    {
        $this->rutas['POST'][$patron] = $accion;
    }

    /** URL interna con la base del proyecto (para vistas). */
    public function url(string $ruta = ''): string
    {
        return $this->base . '/' . ltrim($ruta, '/');
    }

    public function dispatch(): void
    {
        $metodo = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';

        // Quitar la base del proyecto de la URI
        if ($this->base !== '' && str_starts_with($uri, $this->base)) {
            $uri = substr($uri, strlen($this->base));
        }
        // Quitar index.php si aparece en la URI
        $uri = preg_replace('#^/index\.php#', '', $uri);
        $uri = '/' . trim($uri, '/');
        if ($uri === '//') $uri = '/';

        foreach ($this->rutas[$metodo] ?? [] as $patron => $accion) {
            $regex = $this->compilar($patron);
            if (preg_match($regex, $uri, $m)) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                [$controlador, $metodoCtl] = explode('@', $accion);
                $ctl = new $controlador($this);
                $ctl->$metodoCtl(...array_values($params));
                return;
            }
        }

        http_response_code(404);
        $ctl = new Controller($this);
        $ctl->render('errores/404', ['titulo' => 'Página no encontrada']);
    }

    /** Convierte "/ventas/ver/{id}" en expresión regular con grupos nombrados. */
    private function compilar(string $patron): string
    {
        $regex = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $patron);
        return '#^' . $regex . '$#';
    }
}
