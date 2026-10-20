<?php

/**
 * LoteController — Control de lotes de peces:
 * recepción con condiciones del agua (CDU-09), tratamientos (CDU-10)
 * y retiros de unidades (CDU-11). RF-13 a RF-16.
 */
class LoteController extends Controller
{
    public function index(): void
    {
        $this->requiereAuth();
        $this->render('lotes/index', [
            'titulo' => 'Lotes de peces',
            'lotes'  => (new LotePeces())->listar(),
        ]);
    }

    public function crear(): void
    {
        $this->requiereAdmin();
        $this->render('lotes/crear', [
            'titulo'      => 'Registrar lote de peces',
            'proveedores' => (new Proveedor())->listar(true),
        ]);
    }

    public function guardar(): void
    {
        $this->requiereAdmin();

        $d = [
            'producto_id'      => (int) $this->post('producto_id', 0),
            'proveedor_id'     => (int) $this->post('proveedor_id', 0),
            'usuario_id'       => Session::usuario()['id'],
            'fecha_recepcion'  => $this->post('fecha_recepcion', date('Y-m-d')),
            'cantidad_inicial' => (int) $this->post('cantidad_inicial', 0),
            'precio_compra'    => $this->post('precio_compra'),
            'ph'               => $this->post('ph'),
            'temperatura'      => $this->post('temperatura'),
            'amoniaco'         => $this->post('amoniaco'),
            'nitritos'         => $this->post('nitritos'),
            'dureza'           => $this->post('dureza'),
            'observaciones'    => $this->post('observaciones'),
        ];

        if (!$d['producto_id'] || !$d['proveedor_id'] || $d['cantidad_inicial'] <= 0) {
            Session::flash('error', 'Seleccione la especie, el proveedor e indique una cantidad inicial válida.');
            $this->redirigir('lotes/crear');
        }
        if ($d['ph'] !== '' && $d['ph'] !== null && ($d['ph'] < 0 || $d['ph'] > 14)) {
            Session::flash('error', 'El pH debe estar en el rango de 0 a 14.');
            $this->redirigir('lotes/crear');
        }

        try {
            $id = (new LotePeces())->registrar($d);
            Session::flash('ok', 'Lote registrado; la cantidad se sumó al stock.');
            $this->redirigir("lotes/ver/$id");
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
            $this->redirigir('lotes/crear');
        }
    }

    public function ver(string $id): void
    {
        $this->requiereAuth();
        $m = new LotePeces();
        $lote = $m->obtener((int) $id);
        if (!$lote) {
            Session::flash('error', 'El lote no existe.');
            $this->redirigir('lotes');
        }
        $this->render('lotes/ver', [
            'titulo'       => 'Lote ' . $lote['codigo_lote'],
            'l'            => $lote,
            'tratamientos' => $m->tratamientos((int) $id),
            'retiros'      => $m->retiros((int) $id),
            'esAdmin'      => Session::esAdmin(),
        ]);
    }

    /** CDU-10: tratamiento aplicado a un lote (admin). */
    public function guardarTratamiento(string $id): void
    {
        $this->requiereAdmin();
        $loteId = (int) $id;

        $ini = $this->post('fecha_inicio', '');
        $fin = $this->post('fecha_fin', '');
        if ($ini === '') {
            Session::flash('error', 'La fecha de inicio del tratamiento es obligatoria.');
            $this->redirigir("lotes/ver/$loteId");
        }
        if ($fin !== '' && $fin < $ini) {
            Session::flash('error', 'La fecha de fin no puede ser anterior a la fecha de inicio.');
            $this->redirigir("lotes/ver/$loteId");
        }
        if ($this->post('producto_aplicado', '') === '') {
            Session::flash('error', 'Indique el producto aplicado.');
            $this->redirigir("lotes/ver/$loteId");
        }

        try {
            (new Tratamiento())->registrar([
                'lote_id'           => $loteId,
                'usuario_id'        => Session::usuario()['id'],
                'fecha_inicio'      => $ini,
                'fecha_fin'         => $fin ?: null,
                'sintomas'          => $this->post('sintomas'),
                'producto_aplicado' => $this->post('producto_aplicado'),
                'dosis'             => $this->post('dosis'),
                'observaciones'     => $this->post('observaciones'),
            ]);
            Session::flash('ok', 'Tratamiento registrado en el historial del lote.');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
        }
        $this->redirigir("lotes/ver/$loteId");
    }

    /** CDU-11: retiro de unidades de un lote (vendedor y admin). */
    public function guardarRetiro(string $id): void
    {
        $this->requiereAuth();
        $loteId = (int) $id;
        $cantidad = (int) $this->post('cantidad', 0);

        if ($cantidad <= 0) {
            Session::flash('error', 'La cantidad a retirar debe ser mayor que cero.');
            $this->redirigir("lotes/ver/$loteId");
        }

        try {
            (new RetiroLote())->registrar([
                'lote_id'     => $loteId,
                'usuario_id'  => Session::usuario()['id'],
                'cantidad'    => $cantidad,
                'observacion' => $this->post('observacion'),
            ]);
            Session::flash('ok', 'Retiro registrado; el stock se actualizó.');
        } catch (Throwable $e) {
            Session::flash('error', $this->mensajeError($e));
        }
        $this->redirigir("lotes/ver/$loteId");
    }
}
