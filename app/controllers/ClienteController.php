<?php

/**
 * ClienteController — Clientes para el historial de ventas (RF-10).
 */
class ClienteController extends Controller
{
    public function index(): void
    {
        $this->requiereAuth();
        $this->render('clientes/index', [
            'titulo'   => 'Clientes',
            'clientes' => (new Cliente())->listar(),
        ]);
    }

    public function guardar(): void
    {
        $this->requiereAuth();
        $nombre = $this->post('nombre', '');
        if ($nombre === '') {
            Session::flash('error', 'El nombre del cliente es obligatorio.');
            $this->redirigir('clientes');
        }
        try {
            (new Cliente())->crear($nombre, $this->post('telefono'));
            Session::flash('ok', 'Cliente registrado.');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
        }
        $this->redirigir('clientes');
    }

    /** Búsqueda JSON para asociar cliente en la venta. */
    public function buscarJson(): void
    {
        $this->requiereAuth();
        $q = trim($_GET['q'] ?? '');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode((new Cliente())->buscar($q));
    }
}
