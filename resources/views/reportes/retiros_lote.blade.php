@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Unidades retiradas por lote</h2>
        <div>
            <a class="btn btn-sm" href="{{ url('reportes/retiros-lote') }}?exportar=csv">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="{{ url('reportes') }}">← Reportes</a>
        </div>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Lote</th><th>Especie</th><th>Proveedor</th><th>Recepción</th><th class="num">Inicial</th><th class="num">Retirados</th><th class="num">% retirado</th><th class="num">Nro retiros</th><th class="num">Días</th></tr></thead>
        <tbody>
        @forelse ($datos as $r)
            <tr>
                <td><a href="{{ url("lotes/ver/{$r->id_lote}") }}">{{ $r->codigo_lote }}</a></td>
                <td>{{ $r->producto }}</td>
                <td>{{ $r->proveedor }}</td>
                <td>{{ date('d/m/Y', strtotime($r->fecha_recepcion)) }}</td>
                <td class="num">{{ $r->cantidad_inicial }}</td>
                <td class="num">{{ $r->cantidad_retirada }}</td>
                <td class="num">
                    <span class="badge {{ $r->porcentaje_retirado >= 30 ? 'badge-error' : 'badge-ok' }}">
                        {{ $r->porcentaje_retirado }}%
                    </span>
                </td>
                <td class="num">{{ $r->nro_retiros }}</td>
                <td class="num">{{ $r->dias_desde_ingreso }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="vacio">No hay lotes registrados aún.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
