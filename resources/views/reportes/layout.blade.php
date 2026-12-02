@extends('layouts.app')

@section('contenido')
<div class="encabezado-pagina no-print">
    <h1 style="display:flex; align-items:center; gap:10px;"><x-icono :n="trim($__env->yieldContent('icono-reporte', 'grafico'))" tam="26" /> @yield('titulo-reporte')</h1>
    <div style="display:flex; gap:8px;">
        <a class="btn btn-secundario" href="{{ route('reportes.index') }}"><x-icono n="volver" tam="15" /> Volver</a>
        <a class="btn btn-secundario" href="{{ request()->fullUrlWithQuery(['exportar' => 1]) }}"><x-icono n="descargar" tam="15" /> Exportar CSV</a>
        <a class="btn btn-secundario" href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}" title="Abre el diálogo para guardar el reporte como PDF"><x-icono n="archivo" tam="15" /> Exportar PDF</a>
        <button class="btn btn-secundario" onclick="window.print()"><x-icono n="imprimir" tam="15" /> Imprimir</button>
    </div>
</div>

@hasSection('nota')
<div class="banner-info no-print"><x-icono n="info" tam="18" /> @yield('nota')</div>
@endif

<div class="tarjeta">
    <div style="display:none;" class="solo-print">
        <h2>Tropical Fish Acuario — @yield('titulo-reporte')</h2>
        <p>Generado: {{ now()->format('d/m/Y H:i') }} por {{ auth()->user()->usuario }}</p>
    </div>
    @yield('filtros')
    <div class="tabla-responsive">
        @yield('tabla')
    </div>
</div>

@if(request('pdf'))
{{-- Exportar PDF: abre el diálogo del navegador con «Guardar como PDF» y el formato de impresión del reporte --}}
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
@endif
<style>
@media print { .solo-print { display: block !important; margin-bottom: 16px; } }
</style>
@endsection
