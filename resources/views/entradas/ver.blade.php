@extends('layouts.app')

@section('contenido')
@php $vigente = $e->estado === 'registrada'; @endphp
<div class="card">
    <div class="card-head">
        <h2>Entrada {{ $e->codigo }}</h2>
        <div>
            @if ($vigente)
            <details class="edit-inline">
                <summary class="btn btn-sm btn-peligro">Anular entrada</summary>
                <form method="post" action="{{ url("entradas/anular/{$e->id_entrada}") }}" class="edit-popup"
                      data-confirmar="¿Anular esta entrada? Se descontará el stock que ingresó.">
                    @csrf
                    <input type="text" name="motivo_anulacion" required placeholder="Motivo de la anulación *">
                    <button class="btn btn-sm btn-peligro" type="submit">Confirmar anulación</button>
                </form>
            </details>
            @endif
            <a class="btn btn-sm" href="{{ url('entradas') }}">← Entradas</a>
        </div>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>Fecha</small><strong>{{ date('d/m/Y H:i', strtotime($e->fecha_entrada)) }}</strong></div>
        <div class="dato"><small>Proveedor</small><strong>{{ $e->proveedor }}</strong></div>
        <div class="dato"><small>Documento</small><strong>{{ $e->nro_documento ?? '—' }}</strong></div>
        <div class="dato"><small>Registrado por</small><strong>{{ $e->usuario }}</strong></div>
        <div class="dato"><small>Estado</small>
            <strong><span class="badge {{ $vigente ? 'badge-ok' : 'badge-error' }}">{{ ucfirst($e->estado) }}</span></strong>
        </div>
    </div>
    @if ($e->observaciones)
        <p class="texto-gris"><strong>Observaciones:</strong> {{ $e->observaciones }}</p>
    @endif
    @if (!$vigente)
        <div class="alerta alerta-error">Entrada anulada{{ $e->motivo_anulacion ? ': '.$e->motivo_anulacion : '' }}.
            El stock de estas líneas ya fue revertido.</div>
    @endif
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Producto</th><th class="num">Cantidad</th><th class="num">P. compra</th><th class="num">Subtotal</th>@if ($vigente)<th></th>@endif</tr></thead>
        <tbody>
        @foreach ($detalle as $d)
            <tr>
                <td>{{ $d->codigo }}</td>
                <td>{{ $d->nombre }}</td>
                <td class="num">{{ $d->cantidad }} {{ $d->unidad }}</td>
                <td class="num">{{ number_format($d->precio_compra, 2) }}</td>
                <td class="num">{{ number_format($d->subtotal, 2) }}</td>
                @if ($vigente)
                <td class="num">
                    <details class="edit-inline">
                        <summary class="btn btn-sm">Editar</summary>
                        <form method="post" action="{{ url("entradas/{$e->id_entrada}/linea/actualizar") }}" class="edit-popup"
                              data-confirmar="¿Actualizar esta línea? El stock se ajustará por diferencia.">
                            @csrf
                            <input type="hidden" name="id_detalle_entrada" value="{{ $d->id_detalle_entrada }}">
                            <input type="number" name="cantidad" min="1" value="{{ $d->cantidad }}" required>
                            <input type="number" name="precio_compra" min="0" step="0.01" value="{{ $d->precio_compra }}" required>
                            <button class="btn btn-sm btn-primary" type="submit">Guardar</button>
                        </form>
                    </details>
                    <form method="post" action="{{ url("entradas/{$e->id_entrada}/linea/eliminar") }}" style="display:inline"
                          data-confirmar="¿Eliminar esta línea? Se descontará el stock que ingresó.">
                        @csrf
                        <input type="hidden" name="id_detalle_entrada" value="{{ $d->id_detalle_entrada }}">
                        <button class="btn btn-sm btn-peligro">Quitar</button>
                    </form>
                </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <div class="total-linea">Total: {{ number_format($e->total, 2) }} Bs</div>
    @if ($vigente)
        <p class="texto-gris">Editar o quitar una línea ajusta el stock por diferencia. Anular revierte toda la entrada.</p>
    @endif
</div>
@endsection
