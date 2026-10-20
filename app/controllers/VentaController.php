<?php

/**
 * VentaController — Registro y consulta de ventas
 * (CDU-07, CDU-08, HU-08, HU-09: RF-08 a RF-12).
 * La venta y el descuento de stock se ejecutan en una transacción.
 */
class VentaController extends Controller
{
    private const PAGOS  = ['efectivo', 'qr'];
    private const CANALES = ['presencial', 'whatsapp', 'facebook', 'tiktok', 'instagram', 'otro'];

    public function index(): void
    {
        $this->requiereAuth();
        $filtros = [
            'desde'      => $_GET['desde'] ?? '',
            'hasta'      => $_GET['hasta'] ?? '',
            'forma_pago' => $_GET['forma_pago'] ?? '',
            'canal'      => $_GET['canal'] ?? '',
        ];
        $ventas = (new Venta())->listar($filtros);
        $totalPeriodo = array_sum(array_column($ventas, 'total'));
        $this->render('ventas/index', [
            'titulo'        => 'Historial de ventas',
            'ventas'        => $ventas,
            'filtros'       => $filtros,
            'totalPeriodo'  => $totalPeriodo,
        ]);
    }

    public function crear(): void
    {
        $this->requiereAuth();
        $this->render('ventas/crear', ['titulo' => 'Registrar venta']);
    }

    public function guardar(): void
    {
        $this->requiereAuth();

        $pago  = $this->post('forma_pago', '');
        $canal = $this->post('canal', '');
        if (!in_array($pago, self::PAGOS, true) || !in_array($canal, self::CANALES, true)) {
            Session::flash('error', 'Seleccione la forma de pago y el canal de venta.');
            $this->redirigir('ventas/crear');
        }

        // Cliente: existente o nuevo (opcional)
        $clienteId = (int) $this->post('cliente_id', 0);
        $nuevoCliente = $this->post('cliente_nuevo', '');
        if (!$clienteId && $nuevoCliente !== '') {
            $clienteId = (new Cliente())->crear($nuevoCliente, $this->post('cliente_telefono'));
        }

        $productos  = $_POST['producto_id'] ?? [];
        $cantidades = $_POST['cantidad'] ?? [];
        $precios    = $_POST['precio_unitario'] ?? [];

        $lineas = [];
        foreach ($productos as $i => $pid) {
            $pid = (int) $pid;
            $cant = (int) ($cantidades[$i] ?? 0);
            $precio = (float) ($precios[$i] ?? 0);
            if ($pid > 0 && $cant > 0 && $precio >= 0) {
                $lineas[] = [
                    'producto_id'     => $pid,
                    'cantidad'        => $cant,
                    'precio_unitario' => $precio,
                ];
            }
        }
        if (!$lineas) {
            Session::flash('error', 'Agregue al menos un producto con cantidad válida.');
            $this->redirigir('ventas/crear');
        }

        try {
            $id = (new Venta())->registrar([
                'usuario_id'  => Session::usuario()['id'],
                'cliente_id'  => $clienteId ?: null,
                'forma_pago'  => $pago,
                'canal'       => $canal,
            ], $lineas);
            Session::flash('ok', 'Venta registrada correctamente.');
            $this->redirigir("ventas/ver/$id");
        } catch (Throwable $e) {
            // p. ej. "No hay stock suficiente para completar la venta" (trigger)
            Session::flash('error', $this->mensajeError($e));
            $this->redirigir('ventas/crear');
        }
    }

    public function ver(string $id): void
    {
        $this->requiereAuth();
        $m = new Venta();
        $venta = $m->obtener((int) $id);
        if (!$venta) {
            Session::flash('error', 'La venta no existe.');
            $this->redirigir('ventas');
        }
        $this->render('ventas/ver', [
            'titulo'  => 'Venta #' . $venta['id'],
            'v'       => $venta,
            'detalle' => $m->detalle((int) $id),
        ]);
    }
}
