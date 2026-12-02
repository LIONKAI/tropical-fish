@extends('reportes.layout')

@section('titulo', 'Unidades retiradas por lote')
@section('miga'){!! '<a href="'.route('inicio').'">Inicio</a> / <a href="'.route('reportes.index').'">Reportes</a> / <b>Retiros por lote</b>' !!}@endsection
@section('icono-reporte', 'ondas')
@section('titulo-reporte', 'Unidades retiradas por lote')
@section('nota', 'Unidades retiradas de cada lote (acumulado o por periodo), con porcentaje y número de retiros.')

@section('filtros')
<form method="GET" class="no-print" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:14px;">
    <label>Retiros desde <input type="date" name="desde" value="{{ $desde }}" style="padding:7px 10px; border:1px solid var(--borde); border-radius:7px;"></label>
    <label>Hasta <input type="date" name="hasta" value="{{ $hasta }}" style="padding:7px 10px; border:1px solid var(--borde); border-radius:7px;"></label>
    <button class="btn btn-secundario btn-sm" type="submit">Filtrar</button>
    @if($desde || $hasta)<a class="btn btn-secundario btn-sm" href="{{ route('reportes.retiros-lote') }}">Ver todo</a>@endif
</form>
<p class="ayuda" style="margin-bottom:10px;">
    @if($desde || $hasta)
        Periodo: {{ $desde ? \Carbon\Carbon::parse($desde)->format('d/m/Y') : 'inicio' }} al {{ $hasta ? \Carbon\Carbon::parse($hasta)->format('d/m/Y') : 'hoy' }}. «Retiradas» y «N° retiros» cuentan solo los retiros de ese periodo.
    @else
        Acumulado desde el ingreso de cada lote.
    @endif
</p>
@endsection

@section('tabla')
<table class="tabla">
    <thead><tr><th>Lote</th><th>Especie</th><th>Recepción</th><th>Inicial</th><th>Retiradas</th><th>Disponibles</th><th>% retirado</th><th>N° retiros</th><th>Estado</th></tr></thead>
    <tbody>
        @forelse($filas as $f)
        <tr>
            <td><b>{{ $f->codigo }}</b></td>
            <td>{{ $f->especie }}</td>
            <td>{{ \Carbon\Carbon::parse($f->fecha_recepcion)->format('d/m/Y') }}</td>
            <td>{{ $f->cantidad_inicial }}</td>
            <td>{{ $f->total_retirado }}</td>
            <td>{{ $f->disponibles }}</td>
            <td>{{ $f->porcentaje_retirado }}%</td>
            <td>{{ $f->numero_retiros }}</td>
            <td><span class="badge badge-{{ $f->estado }}">{{ str_replace('_',' ',ucfirst($f->estado)) }}</span></td>
        </tr>
        @empty
        <tr><td colspan="9" class="vacio">{{ ($desde || $hasta) ? 'No hay retiros registrados en el periodo seleccionado.' : 'Sin lotes registrados' }}</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
