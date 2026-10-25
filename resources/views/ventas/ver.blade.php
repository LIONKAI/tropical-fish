@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Venta #{{ $v->id }}</h2>
        <div>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="{{ url('ventas') }}">← Ventas</a>
        </div>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>Fecha</small><strong>{{ date('d/m/Y H:i', strtotime($v->fecha)) }}</strong></div>
        <div class="dato"><small>Cliente</small><strong>{{ $v->cliente ?? 'Sin registrar' }}</strong></div>
        <div class="dato"><small>Forma de pago</small><strong>{{ $v->forma_pago === 'qr' ? 'Código QR' : 'Efectivo' }}</strong></div>
        <div class="dato"><small>Canal</small><strong>{{ ucfirst($v->canal) }}</strong></div>
        <div class="dato"><small>Registrado por</small><strong>{{ $v->usuario }}</strong></div>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Producto</th><th class="num">Cantidad</th><th class="num">P. unitario</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        @foreach ($detalle as $d)
            <tr>
                <td>{{ $d->codigo }}</td>
                <td>{{ $d->nombre }}</td>
                <td class="num">{{ $d->cantidad }} {{ $d->unidad }}</td>
                <td class="num">{{ number_format($d->precio_unitario, 2) }}</td>
                <td class="num">{{ number_format($d->subtotal, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <div class="total-linea">Total: {{ number_format($v->total, 2) }} Bs</div>
</div>
@endsection
