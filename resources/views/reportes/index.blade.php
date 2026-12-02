@extends('layouts.app')

@section('titulo', 'Reportes')
@section('miga')<a href="{{ route('inicio') }}">Inicio</a> / <b>Reportes</b>@endsection
@section('contenido')
<div class="encabezado-pagina"><h1>Reportes</h1></div>

@php
$reportes = [
    ['podio', '', 'Productos más vendidos', 'Ranking por unidades y monto vendido.', 'reportes.mas-vendidos'],
    ['alerta', 'rojo', 'Stock crítico', 'Productos que requieren reposición.', 'reportes.stock-critico'],
    ['calendario', '', 'Historial de ventas', 'Ventas por día, semana o mes.', 'reportes.historial-ventas'],
    ['ondas', '', 'Unidades retiradas por lote', 'Total de bajas de cada lote desde su ingreso.', 'reportes.retiros-lote'],
    ['escudo', 'ambar', 'Productos con control especial', 'Medicamentos y reactivos regulados.', 'reportes.control-especial'],
];
@endphp
<div class="grid-reportes-6">
    @foreach($reportes as $i => [$icono, $color, $titulo, $desc, $ruta])
    <div class="tarjeta tarjeta-reporte {{ $i < 3 ? 'tres' : 'dos' }}">
        <x-icono :n="$icono" class="icono-grande {{ $color }}" tam="40" />
        <h3>{{ $titulo }}</h3>
        <p>{{ $desc }}</p>
        <a class="btn btn-secundario" href="{{ route($ruta) }}">Ver reporte →</a>
    </div>
    @endforeach
</div>
@endsection
