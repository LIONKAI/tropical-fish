@extends('layouts.app')

@section('contenido')
<div class="grid-cards">
    <div class="card card-stat">
        <div class="stat-num">{{ number_format($totalHoy, 2) }} <small>Bs</small></div>
        <div class="stat-label">Ventas de hoy</div>
    </div>
    <div class="card card-stat">
        <div class="stat-num">{{ (int) $mes->numero }}</div>
        <div class="stat-label">Ventas del mes — {{ number_format($mes->monto, 2) }} Bs</div>
    </div>
    <div class="card card-stat">
        <div class="stat-num">{{ $numProductos }}</div>
        <div class="stat-label">Productos activos</div>
    </div>
    <div class="card card-stat {{ $numCritico > 0 ? 'stat-alerta' : '' }}">
        <div class="stat-num">{{ $numCritico }}</div>
        <div class="stat-label">Productos en stock crítico</div>
    </div>
</div>

@if ($numCritico > 0)
<div class="card">
    <div class="card-head">
        <h2>Alerta de stock mínimo</h2>
        <a class="btn btn-sm" href="{{ url('reportes/stock-critico') }}">Ver reporte</a>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Producto</th><th>Stock</th><th>Mínimo</th><th>Proveedor</th><th>Teléfono</th></tr></thead>
        <tbody>
        @foreach (array_slice($stockCritico, 0, 8) as $r)
            <tr class="fila-alerta">
                <td>{{ $r->nombre }}</td>
                <td><strong>{{ $r->stock }}</strong></td>
                <td>{{ $r->stock_minimo }}</td>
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
        <div class="card-head"><h2>Accesos rápidos</h2></div>
        <div class="acciones-rapidas">
            <a class="btn btn-primary" href="{{ url('ventas/crear') }}">Nueva venta</a>
            <a class="btn" href="{{ url('lotes/crear') }}">Recibir lote de peces</a>
            <a class="btn" href="{{ url('entradas/crear') }}">Entrada de mercadería</a>
            <a class="btn" href="{{ url('productos/crear') }}">Nuevo producto</a>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Productos con control especial</h2>
            <a class="btn btn-sm" href="{{ url('reportes/control-especial') }}">Ver todos</a>
        </div>
        @if (empty($vencimientos))
            <p class="vacio">No hay productos marcados con control especial.</p>
        @else
            <ul class="lista-simple">
            @foreach (array_slice($vencimientos, 0, 6) as $v)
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
