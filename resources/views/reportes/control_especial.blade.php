@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Productos con control especial</h2>
        <div>
            <a class="btn btn-sm" href="{{ url('reportes/control-especial') }}?exportar=csv">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="{{ url('reportes') }}">← Reportes</a>
        </div>
    </div>
    <p class="texto-gris">Medicamentos, reactivos y demás productos sujetos a normativa (SENASAG).</p>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Stock</th><th>Nota de control</th><th>Vencimiento</th></tr></thead>
        <tbody>
        @forelse ($datos as $r)
            @php $vencido = $r->fecha_vencimiento && $r->fecha_vencimiento < date('Y-m-d'); @endphp
            <tr class="{{ $vencido ? 'fila-alerta' : '' }}">
                <td>{{ $r->codigo }}</td>
                <td>{{ $r->nombre }}</td>
                <td>{{ $r->categoria }}</td>
                <td class="num">{{ $r->stock_actual }}</td>
                <td>{{ $r->nota_control ?? '—' }}</td>
                <td>
                    @if ($r->fecha_vencimiento)
                        <span class="badge {{ $vencido ? 'badge-error' : 'badge-aviso' }}">
                            {{ date('d/m/Y', strtotime($r->fecha_vencimiento)) }}{{ $vencido ? ' — vencido' : '' }}
                        </span>
                    @else — @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="vacio">No hay productos marcados con control especial.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
