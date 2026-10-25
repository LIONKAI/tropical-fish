@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Historial de ventas</h2>
        <a class="btn btn-primary btn-sm" href="{{ url('ventas/crear') }}">+ Nueva venta</a>
    </div>

    <form class="toolbar" method="get" action="{{ url('ventas') }}">
        <div class="campo">
            <label>Desde</label>
            <input type="date" name="desde" value="{{ $filtros['desde'] }}">
        </div>
        <div class="campo">
            <label>Hasta</label>
            <input type="date" name="hasta" value="{{ $filtros['hasta'] }}">
        </div>
        <div class="campo">
            <label>Forma de pago</label>
            <select name="forma_pago">
                <option value="">Todas</option>
                <option value="efectivo" {{ $filtros['forma_pago'] === 'efectivo' ? 'selected' : '' }}>Efectivo</option>
                <option value="qr"       {{ $filtros['forma_pago'] === 'qr' ? 'selected' : '' }}>QR</option>
            </select>
        </div>
        <div class="campo">
            <label>Canal</label>
            <select name="canal">
                <option value="">Todos</option>
                @foreach (['presencial','whatsapp','facebook','tiktok','instagram','otro'] as $c)
                    <option value="{{ $c }}" {{ $filtros['canal'] === $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn btn-sm" href="{{ url('ventas') }}">Limpiar</a>
    </form>

    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Nro</th><th>Fecha</th><th>Cliente</th><th>Pago</th><th>Canal</th><th class="num">Líneas</th><th class="num">Total (Bs)</th><th>Vendedor</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($ventas as $v)
            <tr>
                <td>#{{ $v->id }}</td>
                <td>{{ date('d/m/Y H:i', strtotime($v->fecha)) }}</td>
                <td>{{ $v->cliente ?? '—' }}</td>
                <td><span class="badge badge-info">{{ $v->forma_pago === 'qr' ? 'QR' : 'Efectivo' }}</span></td>
                <td>{{ ucfirst($v->canal) }}</td>
                <td class="num">{{ $v->lineas }}</td>
                <td class="num">{{ number_format($v->total, 2) }}</td>
                <td>{{ $v->usuario }}</td>
                <td><a class="btn btn-sm" href="{{ url("ventas/ver/{$v->id}") }}">Ver</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="vacio">No hay ventas en el periodo seleccionado.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="total-linea">Total del periodo: {{ number_format($totalPeriodo, 2) }} Bs</div>
</div>
@endsection
