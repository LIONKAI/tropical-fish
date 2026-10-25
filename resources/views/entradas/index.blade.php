@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Entradas de mercadería</h2>
        <a class="btn btn-primary btn-sm" href="{{ url('entradas/crear') }}">+ Nueva entrada</a>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Nro</th><th>Fecha</th><th>Proveedor</th><th>Documento</th><th class="num">Líneas</th><th class="num">Total (Bs)</th><th>Registrado por</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($entradas as $e)
            <tr>
                <td>#{{ $e->id }}</td>
                <td>{{ date('d/m/Y H:i', strtotime($e->fecha)) }}</td>
                <td>{{ $e->proveedor }}</td>
                <td>{{ $e->nro_documento ?? '—' }}</td>
                <td class="num">{{ $e->lineas }}</td>
                <td class="num">{{ number_format($e->total, 2) }}</td>
                <td>{{ $e->usuario }}</td>
                <td><a class="btn btn-sm" href="{{ url("entradas/ver/{$e->id}") }}">Ver</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="vacio">No hay entradas registradas.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
