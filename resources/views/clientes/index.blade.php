@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head"><h2>Clientes</h2></div>

    <form class="toolbar" method="post" action="{{ url('clientes/guardar') }}">
        @csrf
        <div class="campo">
            <label for="ci_nit">CI / NIT</label>
            <input type="text" id="ci_nit" name="ci_nit" placeholder="Opcional">
        </div>
        <div class="campo">
            <label for="nombre">Nombre *</label>
            <input type="text" id="nombre" name="nombre" required>
        </div>
        <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="tel" id="telefono" name="telefono">
        </div>
        <button class="btn btn-primary" type="submit">+ Registrar cliente</button>
    </form>

    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Código</th><th>CI/NIT</th><th>Nombre</th><th>Teléfono</th><th class="num">Ventas</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($clientes as $c)
            <tr class="{{ $c->activo ? '' : 'inactivo' }}">
                <td>{{ $c->codigo }}</td>
                <td>{{ $c->ci_nit ?? '—' }}</td>
                <td>{{ $c->nombre }}</td>
                <td>{{ $c->telefono ?? '—' }}</td>
                <td class="num">{{ $c->num_ventas }}</td>
                <td><span class="badge {{ $c->activo ? 'badge-ok' : 'badge-error' }}">{{ $c->activo ? 'Activo' : 'Inactivo' }}</span></td>
                <td class="num">
                    <details class="edit-inline">
                        <summary class="btn btn-sm">Editar</summary>
                        <form method="post" action="{{ url("clientes/actualizar/{$c->id_cliente}") }}" class="edit-popup">
                            @csrf
                            <input type="text" name="ci_nit" value="{{ $c->ci_nit }}" placeholder="CI / NIT">
                            <input type="text" name="nombre" value="{{ $c->nombre }}" required>
                            <input type="tel" name="telefono" value="{{ $c->telefono }}" placeholder="Teléfono">
                            <input type="email" name="email" value="{{ $c->email }}" placeholder="Correo">
                            <button class="btn btn-sm btn-primary" type="submit">Guardar</button>
                        </form>
                    </details>
                    <form method="post" action="{{ url("clientes/estado/{$c->id_cliente}") }}" style="display:inline"
                          data-confirmar="¿Cambiar el estado de este cliente?">
                        @csrf
                        <button class="btn btn-sm">{{ $c->activo ? 'Desactivar' : 'Activar' }}</button>
                    </form>
                    <form method="post" action="{{ url("clientes/eliminar/{$c->id_cliente}") }}" style="display:inline"
                          data-confirmar="¿Eliminar definitivamente este cliente? Solo si no tiene ventas.">
                        @csrf
                        <button class="btn btn-sm btn-peligro">Eliminar</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="vacio">No hay clientes registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
