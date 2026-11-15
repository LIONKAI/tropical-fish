@extends('layouts.app')

@section('contenido')
@php $esAdmin = auth()->user()->esAdmin(); @endphp
<div class="grid-cards">
    <div class="card card-stat">
        <div class="stat-num">{{ number_format($hoy->monto, 2) }} <small>Bs</small></div>
        <div class="stat-label">Ventas de hoy ({{ (int) $hoy->numero }})</div>
    </div>
    <div class="card card-stat {{ $numCritico > 0 ? 'stat-alerta' : '' }}">
        <div class="stat-num">{{ $numCritico }}</div>
        <div class="stat-label">Productos en stock crítico</div>
    </div>
    <div class="card card-stat">
        <div class="stat-num">{{ (int) ($lotes->activos ?? 0) }}</div>
        <div class="stat-label">Lotes activos{{ ($lotes->en_tratamiento ?? 0) > 0 ? ' — '.$lotes->en_tratamiento.' en tratamiento' : '' }}</div>
    </div>
    <div class="card card-stat">
        <div class="stat-num">{{ $numProductos }}</div>
        <div class="stat-label">Productos registrados</div>
    </div>
</div>

@if ($numCritico > 0)
<div class="card">
    <div class="card-head">
        <h2>Alerta de stock mínimo</h2>
        @if ($esAdmin)<a class="btn btn-sm" href="{{ url('reportes/stock-critico') }}">Ver reporte</a>@endif
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Producto</th><th class="num">Stock</th><th class="num">Mínimo</th><th>Proveedor</th><th>Teléfono</th></tr></thead>
        <tbody>
        @foreach (array_slice($stockCritico, 0, 8) as $r)
            <tr class="fila-alerta">
                <td>{{ $r->codigo }}</td>
                <td>{{ $r->nombre }}</td>
                <td class="num"><strong>{{ $r->stock_actual }}</strong></td>
                <td class="num">{{ $r->stock_minimo }}</td>
                <td>{{ $r->proveedor ?? '—' }}</td>
                <td>{{ $r->telefono_proveedor ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endif

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Últimas ventas</h2>
            <a class="btn btn-sm" href="{{ url('ventas') }}">Historial</a>
        </div>
        @if (empty($ultimasVentas))
            <p class="vacio">Aún no hay ventas registradas.</p>
        @else
        <div class="tabla-responsive">
        <table>
            <thead><tr><th>Código</th><th>Cliente</th><th>Pago</th><th class="num">Total</th></tr></thead>
            <tbody>
            @foreach ($ultimasVentas as $v)
                <tr>
                    <td><a href="{{ url("ventas/ver/{$v->id_venta}") }}">{{ $v->codigo }}</a></td>
                    <td>{{ $v->cliente ?? 'Cliente general' }}</td>
                    <td>{{ strtoupper($v->forma_pago) }}</td>
                    <td class="num">{{ number_format($v->total, 2) }} Bs</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        @endif
    </div>
    <div class="card">
        <div class="card-head"><h2>Accesos rápidos</h2></div>
        <div class="acciones-rapidas">
            <a class="btn btn-primary" href="{{ url('ventas/crear') }}">Nueva venta</a>
            @if ($esAdmin)
            <a class="btn" href="{{ url('lotes/crear') }}">Recibir lote de peces</a>
            <a class="btn" href="{{ url('entradas/crear') }}">Entrada de mercadería</a>
            <a class="btn" href="{{ url('productos/crear') }}">Nuevo producto</a>
            @endif
        </div>
        @if (!empty($vencimientos))
        <h2 class="mt">Control especial por vencer</h2>
        <ul class="lista-simple">
            @foreach (array_slice($vencimientos, 0, 5) as $v)
                <li>
                    {{ $v->nombre }}
                    <span class="badge badge-aviso">{{ $v->fecha_vencimiento ?? 'sin venc.' }}</span>
                </li>
            @endforeach
        </ul>
        @endif
    </div>
</div>
@endsection
