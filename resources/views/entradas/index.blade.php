@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Entradas de mercadería</h2>
        <a class="btn btn-primary btn-sm" href="{{ url('entradas/crear') }}">+ Nueva entrada</a>
    </div>

    <form class="toolbar" method="get" action="{{ url('entradas') }}">
        <div class="campo">
            <label for="desde">Desde</label>
            <input type="date" id="desde" name="desde" value="{{ $filtros['desde'] }}">
        </div>
        <div class="campo">
            <label for="hasta">Hasta</label>
            <input type="date" id="hasta" name="hasta" value="{{ $filtros['hasta'] }}">
        </div>
        <div class="campo">
            <label for="proveedor">Proveedor</label>
            <select id="proveedor" name="proveedor">
                <option value="0">Todos</option>
                @foreach ($proveedores as $pr)
                    <option value="{{ $pr->id_proveedor }}" {{ $filtros['proveedor'] == $pr->id_proveedor ? 'selected' : '' }}>{{ $pr->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                <option value="registrada" {{ $filtros['estado'] === 'registrada' ? 'selected' : '' }}>Registrada</option>
                <option value="anulada" {{ $filtros['estado'] === 'anulada' ? 'selected' : '' }}>Anulada</option>
            </select>
        </div>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn btn-sm" href="{{ url('entradas') }}">Limpiar</a>
    </form>

    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Código</th><th>Fecha</th><th>Nº doc.</th><th>Proveedor</th><th>Registró</th><th class="num">Ítems</th><th class="num">Total (Bs)</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($entradas as $e)
            <tr class="{{ $e->estado === 'anulada' ? 'inactivo' : '' }}">
                <td><a href="{{ url("entradas/ver/{$e->id_entrada}") }}">{{ $e->codigo }}</a></td>
                <td>{{ date('d/m/Y H:i', strtotime($e->fecha_entrada)) }}</td>
                <td>{{ $e->nro_documento ?? '—' }}</td>
                <td>{{ $e->proveedor }}</td>
                <td>{{ $e->usuario }}</td>
                <td class="num">{{ $e->items }}</td>
                <td class="num">{{ number_format($e->total, 2) }}</td>
                <td><span class="badge {{ $e->estado === 'anulada' ? 'badge-error' : 'badge-ok' }}">{{ ucfirst($e->estado) }}</span></td>
                <td class="num"><a class="btn btn-sm" href="{{ url("entradas/ver/{$e->id_entrada}") }}">Ver</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="vacio">No hay entradas registradas.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
