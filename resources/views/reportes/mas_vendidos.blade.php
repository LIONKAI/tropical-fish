@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Productos más vendidos</h2>
        <div>
            <a class="btn btn-sm" href="{{ url('reportes/mas-vendidos') . '?' . http_build_query(array_filter(['desde' => $desde, 'hasta' => $hasta, 'exportar' => 'csv'])) }}">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="{{ url('reportes') }}">← Reportes</a>
        </div>
    </div>
    <form class="toolbar" method="get" action="{{ url('reportes/mas-vendidos') }}">
        <div class="campo"><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $desde ?? '' }}"></div>
        <div class="campo"><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $hasta ?? '' }}"></div>
        <button class="btn" type="submit">Filtrar</button>
    </form>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>#</th><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Unidades</th><th class="num">Nro ventas</th><th class="num">Monto (Bs)</th></tr></thead>
        <tbody>
        @forelse ($datos as $i => $r)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $r->codigo }}</td>
                <td>{{ $r->nombre }}</td>
                <td>{{ $r->categoria }}</td>
                <td class="num">{{ $r->unidades_vendidas }}</td>
                <td class="num">{{ $r->nro_ventas }}</td>
                <td class="num">{{ number_format($r->monto_vendido, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="vacio">No hay datos para el periodo seleccionado.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
