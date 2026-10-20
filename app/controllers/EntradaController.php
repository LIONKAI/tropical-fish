<?php

/**
 * EntradaController — Entradas de mercadería, no peces
 * (CDU-06, HU-06, RF-06). El stock se actualiza por triggers.
 */
class EntradaController extends Controller
{
    public function index(): void
    {
        $this->requiereAdmin();
        $this->render('entradas/index', [
            'titulo'   => 'Entradas de mercadería',
            'entradas' => (new EntradaMercaderia())->listar(),
        ]);
    }

    public function crear(): void
    {
        $this->requiereAdmin();
        $this->render('entradas/crear', [
            'titulo'      => 'Nueva entrada de mercadería',
            'proveedores' => (new Proveedor())->listar(true),
        ]);
    }

    public function guardar(): void
    {
        $this->requiereAdmin();

        $proveedorId = (int) $this->post('proveedor_id', 0);
        $productos   = $_POST['producto_id'] ?? [];
        $cantidades  = $_POST['cantidad'] ?? [];
        $precios     = $_POST['precio_compra'] ?? [];

        if (!$proveedorId) {
            Session::flash('error', 'Debe seleccionar el proveedor.');
            $this->redirigir('entradas/crear');
        }

        $lineas = [];
        foreach ($productos as $i => $pid) {
            $pid = (int) $pid;
            $cant = (int) ($cantidades[$i] ?? 0);
            $precio = (float) ($precios[$i] ?? 0);
            if ($pid > 0 && $cant > 0 && $precio >= 0) {
                $lineas[] = ['producto_id' => $pid, 'cantidad' => $cant, 'precio_compra' => $precio];
            }
        }
        if (!$lineas) {
            Session::flash('error', 'Agregue al menos un producto con cantidad válida.');
            $this->redirigir('entradas/crear');
        }

        try {
            $id = (new EntradaMercaderia())->registrar([
                'proveedor_id'  => $proveedorId,
                'usuario_id'    => Session::usuario()['id'],
                'nro_documento' => $this->post('nro_documento'),
                'observacion'   => $this->post('observacion'),
            ], $lineas);
            Session::flash('ok', 'Entrada registrada; el stock se actualizó automáticamente.');
            $this->redirigir("entradas/ver/$id");
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
            $this->redirigir('entradas/crear');
        }
    }

    public function ver(string $id): void
    {
        $this->requiereAdmin();
        $m = new EntradaMercaderia();
        $entrada = $m->obtener((int) $id);
        if (!$entrada) {
            Session::flash('error', 'La entrada no existe.');
            $this->redirigir('entradas');
        }
        $this->render('entradas/ver', [
            'titulo'  => 'Entrada #' . $entrada['id'],
            'e'       => $entrada,
            'detalle' => $m->detalle((int) $id),
        ]);
    }
}
