@extends('layouts.app')

@section('contenido')
@php $vigente = $v->estado === 'registrada'; @endphp
<div class="card">
    <div class="card-head">
        <h2>Venta {{ $v->codigo }}</h2>
        <div>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            @if ($vigente)
            <details class="edit-inline">
                <summary class="btn btn-sm btn-peligro">Anular venta</summary>
                <form method="post" action="{{ url("ventas/anular/{$v->id_venta}") }}" class="edit-popup"
                      data-confirmar="¿Anular esta venta? Los productos volverán al stock.">
                    @csrf
                    <input type="text" name="motivo_anulacion" required placeholder="Motivo de la anulación *">
                    <button class="btn btn-sm btn-peligro" type="submit">Confirmar anulación</button>
                </form>
            </details>
            @endif
            <a class="btn btn-sm" href="{{ url('ventas') }}">← Ventas</a>
        </div>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>Fecha</small><strong>{{ date('d/m/Y H:i', strtotime($v->fecha_venta)) }}</strong></div>
        <div class="dato"><small>Cliente</small><strong>{{ $v->cliente ?? 'Cliente general' }}{{ $v->cliente_ci ? ' ('.$v->cliente_ci.')' : '' }}</strong></div>
        <div class="dato"><small>Forma de pago</small><strong>{{ $v->forma_pago === 'qr' ? 'Código QR' : 'Efectivo' }}</strong></div>
        <div class="dato"><small>Canal</small><strong>{{ ucfirst($v->canal) }}</strong></div>
        <div class="dato"><small>Atendido por</small><strong>{{ $v->usuario }}</strong></div>
        <div class="dato"><small>Estado</small>
            <strong><span class="badge {{ $vigente ? 'badge-ok' : 'badge-error' }}">{{ ucfirst($v->estado) }}</span></strong>
        </div>
    </div>
    @if ($v->observaciones)
        <p class="texto-gris"><strong>Observaciones:</strong> {{ $v->observaciones }}</p>
    @endif
    @if (!$vigente)
        <div class="alerta alerta-error">Venta anulada{{ $v->motivo_anulacion ? ': '.$v->motivo_anulacion : '' }}.
            El stock de estas líneas ya fue devuelto al inventario.</div>
    @endif
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Producto</th><th class="num">Cantidad</th><th class="num">P. unitario</th><th class="num">Subtotal</th>@if ($vigente)<th></th>@endif</tr></thead>
        <tbody>
        @foreach ($detalle as $d)
            <tr>
                <td>{{ $d->codigo }}</td>
                <td>{{ $d->nombre }}</td>
                <td class="num">{{ $d->cantidad }} {{ $d->unidad }}</td>
                <td class="num">{{ number_format($d->precio_unitario, 2) }}</td>
                <td class="num">{{ number_format($d->subtotal, 2) }}</td>
                @if ($vigente)
                <td class="num">
                    <details class="edit-inline">
                        <summary class="btn btn-sm">Editar</summary>
                        <form method="post" action="{{ url("ventas/{$v->id_venta}/linea/actualizar") }}" class="edit-popup"
                              data-confirmar="¿Actualizar esta línea? El stock se ajusta por diferencia.">
                            @csrf
                            <input type="hidden" name="id_detalle" value="{{ $d->id_detalle }}">
                            <input type="number" name="cantidad" min="1" value="{{ $d->cantidad }}" required>
                            <input type="number" name="precio_unitario" min="0" step="0.01" value="{{ $d->precio_unitario }}" required>
                            <button class="btn btn-sm btn-primary" type="submit">Guardar</button>
                        </form>
                    </details>
                    <form method="post" action="{{ url("ventas/{$v->id_venta}/linea/eliminar") }}" style="display:inline"
                          data-confirmar="¿Quitar esta línea? El producto volverá al stock.">
                        @csrf
                        <input type="hidden" name="id_detalle" value="{{ $d->id_detalle }}">
                        <button class="btn btn-sm btn-peligro">Quitar</button>
                    </form>
                </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <div class="total-linea">Total: {{ number_format($v->total, 2) }} Bs</div>
    @if ($vigente)
        <p class="texto-gris">Editar o quitar una línea ajusta el stock y el total. Anular la venta devuelve todo al inventario.</p>
    @endif
</div>
@endsection
