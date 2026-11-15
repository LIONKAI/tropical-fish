@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Productos en stock crítico</h2>
        <div>
            <a class="btn btn-sm" href="{{ url('reportes/stock-critico') }}?exportar=csv">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="{{ url('reportes') }}">← Reportes</a>
        </div>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Stock</th><th class="num">Mínimo</th><th class="num">Faltante</th><th>Proveedor</th><th>Teléfono</th></tr></thead>
        <tbody>
        @forelse ($datos as $r)
            <tr class="fila-alerta">
                <td>{{ $r->codigo }}</td>
                <td>{{ $r->nombre }}</td>
                <td>{{ $r->categoria }}</td>
                <td class="num"><span class="badge badge-error">{{ $r->stock_actual }}</span></td>
                <td class="num">{{ $r->stock_minimo }}</td>
                <td class="num">{{ $r->faltante }}</td>
                <td>{{ $r->proveedor ?? '—' }}</td>
                <td>{{ $r->telefono_proveedor ?? '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="vacio">Ningún producto está en su stock mínimo. Todo en orden.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
