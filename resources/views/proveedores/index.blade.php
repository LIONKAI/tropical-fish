@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Proveedores</h2>
        <a class="btn btn-primary btn-sm" href="{{ url('proveedores/crear') }}">+ Nuevo proveedor</a>
    </div>

    <form class="toolbar" method="get" action="{{ url('proveedores') }}">
        <div class="campo">
            <label for="q">Buscar</label>
            <input type="text" id="q" name="q" value="{{ $filtros['q'] }}" placeholder="Nombre, código o NIT...">
        </div>
        <div class="campo">
            <label for="tipo">Tipo</label>
            <select id="tipo" name="tipo">
                <option value="">Todos</option>
                <option value="fijo" {{ $filtros['tipo'] === 'fijo' ? 'selected' : '' }}>Fijo</option>
                <option value="eventual" {{ $filtros['tipo'] === 'eventual' ? 'selected' : '' }}>Eventual</option>
            </select>
        </div>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn btn-sm" href="{{ url('proveedores') }}">Limpiar</a>
    </form>

    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Código</th><th>NIT</th><th>Nombre</th><th>Teléfono</th><th>Tipo</th><th class="num">Prod.</th><th class="num">Lotes</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($proveedores as $pr)
            <tr class="{{ $pr->activo ? '' : 'inactivo' }}">
                <td>{{ $pr->codigo }}</td>
                <td>{{ $pr->nit ?? '—' }}</td>
                <td>{{ $pr->nombre }}</td>
                <td>{{ $pr->telefono ?? '—' }}</td>
                <td><span class="badge {{ $pr->tipo === 'fijo' ? 'badge-info' : 'badge-ok' }}">{{ ucfirst($pr->tipo) }}</span></td>
                <td class="num">{{ $pr->num_productos }}</td>
                <td class="num">{{ $pr->num_lotes }}</td>
                <td><span class="badge {{ $pr->activo ? 'badge-ok' : 'badge-error' }}">{{ $pr->activo ? 'Activo' : 'Inactivo' }}</span></td>
                <td class="num">
                    <a class="btn btn-sm" href="{{ url("proveedores/ver/{$pr->id_proveedor}") }}">Ver</a>
                    <a class="btn btn-sm" href="{{ url("proveedores/editar/{$pr->id_proveedor}") }}">Editar</a>
                    <form method="post" action="{{ url("proveedores/estado/{$pr->id_proveedor}") }}" style="display:inline"
                          data-confirmar="¿Cambiar el estado de este proveedor?">
                        @csrf
                        <button class="btn btn-sm">{{ $pr->activo ? 'Desactivar' : 'Activar' }}</button>
                    </form>
                    <form method="post" action="{{ url("proveedores/eliminar/{$pr->id_proveedor}") }}" style="display:inline"
                          data-confirmar="¿Eliminar definitivamente este proveedor? Solo si no tiene productos, entradas ni lotes.">
                        @csrf
                        <button class="btn btn-sm btn-peligro">Eliminar</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="vacio">No hay proveedores registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
