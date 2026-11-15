@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Historial de ventas</h2>
        <a class="btn btn-primary btn-sm" href="{{ url('ventas/crear') }}">+ Nueva venta</a>
    </div>

    <form class="toolbar" method="get" action="{{ url('ventas') }}">
        <div class="campo">
            <label for="desde">Desde</label>
            <input type="date" id="desde" name="desde" value="{{ $filtros['desde'] }}">
        </div>
        <div class="campo">
            <label for="hasta">Hasta</label>
            <input type="date" id="hasta" name="hasta" value="{{ $filtros['hasta'] }}">
        </div>
        <div class="campo">
            <label for="forma_pago">Forma de pago</label>
            <select id="forma_pago" name="forma_pago">
                <option value="">Todas</option>
                <option value="efectivo" {{ $filtros['forma_pago'] === 'efectivo' ? 'selected' : '' }}>Efectivo</option>
                <option value="qr"       {{ $filtros['forma_pago'] === 'qr' ? 'selected' : '' }}>QR</option>
            </select>
        </div>
        <div class="campo">
            <label for="canal">Canal</label>
            <select id="canal" name="canal">
                <option value="">Todos</option>
                @foreach (['presencial','whatsapp','facebook','tiktok','instagram','otro'] as $c)
                    <option value="{{ $c }}" {{ $filtros['canal'] === $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todas</option>
                <option value="registrada" {{ $filtros['estado'] === 'registrada' ? 'selected' : '' }}>Registrada</option>
                <option value="anulada" {{ $filtros['estado'] === 'anulada' ? 'selected' : '' }}>Anulada</option>
            </select>
        </div>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn btn-sm" href="{{ url('ventas') }}">Limpiar</a>
    </form>

    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Código</th><th>Fecha</th><th>Cliente</th><th>Pago</th><th>Canal</th><th class="num">Ítems</th><th class="num">Total (Bs)</th><th>Estado</th><th>Vendedor</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($ventas as $v)
            <tr class="{{ $v->estado === 'anulada' ? 'inactivo' : '' }}">
                <td><a href="{{ url("ventas/ver/{$v->id_venta}") }}">{{ $v->codigo }}</a></td>
                <td>{{ date('d/m/Y H:i', strtotime($v->fecha_venta)) }}</td>
                <td>{{ $v->cliente ?? '—' }}</td>
                <td><span class="badge badge-info">{{ $v->forma_pago === 'qr' ? 'QR' : 'Efectivo' }}</span></td>
                <td>{{ ucfirst($v->canal) }}</td>
                <td class="num">{{ $v->items }}</td>
                <td class="num">{{ number_format($v->total, 2) }}</td>
                <td><span class="badge {{ $v->estado === 'anulada' ? 'badge-error' : 'badge-ok' }}">{{ ucfirst($v->estado) }}</span></td>
                <td>{{ $v->usuario }}</td>
                <td><a class="btn btn-sm" href="{{ url("ventas/ver/{$v->id_venta}") }}">Ver</a></td>
            </tr>
        @empty
            <tr><td colspan="10" class="vacio">No hay ventas en el periodo seleccionado.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="total-linea">Total del periodo (ventas vigentes): {{ number_format($totalPeriodo, 2) }} Bs</div>
</div>
@endsection
