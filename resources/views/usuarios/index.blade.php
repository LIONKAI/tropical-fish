@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Usuarios del sistema</h2>
        <div>
            <a class="btn btn-sm" href="{{ url('usuarios/sesiones') }}">Sesiones</a>
            <a class="btn btn-primary btn-sm" href="{{ url('usuarios/crear') }}">+ Nuevo usuario</a>
        </div>
    </div>

    @if (!empty($solicitudes))
        <div class="alerta alerta-aviso">
            Solicitudes de restablecimiento de clave pendientes:
            <strong>{{ implode(', ', array_column($solicitudes, 'usuario')) }}</strong>
            — use el botón "Restablecer" en la fila del usuario.
        </div>
    @endif

    <div class="tabla-responsive">
    <table>
        <thead>
            <tr><th>Código</th><th>CI</th><th>Nombre completo</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th></th></tr>
        </thead>
        <tbody>
        @foreach ($usuarios as $u)
            <tr class="{{ $u->activo ? '' : 'inactivo' }}">
                <td>{{ $u->codigo }}</td>
                <td>{{ $u->ci ?? '—' }}</td>
                <td>{{ $u->nombre_completo }}</td>
                <td>{{ $u->usuario }}</td>
                <td><span class="badge {{ $u->rol === 'administrador' ? 'badge-info' : 'badge-ok' }}">{{ ucfirst($u->rol) }}</span></td>
                <td><span class="badge {{ $u->activo ? 'badge-ok' : 'badge-error' }}">{{ $u->activo ? 'Activo' : 'Inactivo' }}</span></td>
                <td>{{ $u->ultimo_acceso ? $u->ultimo_acceso->format('d/m/Y H:i') : '—' }}</td>
                <td class="num">
                    <a class="btn btn-sm" href="{{ url("usuarios/editar/{$u->id_usuario}") }}">Editar</a>
                    <form method="post" action="{{ url("usuarios/restablecer-clave/{$u->id_usuario}") }}" style="display:inline"
                          data-confirmar="¿Generar una clave temporal para este usuario?">
                        @csrf
                        <button class="btn btn-sm">Restablecer clave</button>
                    </form>
                    <form method="post" action="{{ url("usuarios/estado/{$u->id_usuario}") }}" style="display:inline"
                          data-confirmar="¿Cambiar el estado de este usuario?">
                        @csrf
                        <button class="btn btn-sm">{{ $u->activo ? 'Desactivar' : 'Reactivar' }}</button>
                    </form>
                    <form method="post" action="{{ url("usuarios/eliminar/{$u->id_usuario}") }}" style="display:inline"
                          data-confirmar="¿Eliminar definitivamente este usuario? Solo si no registró movimientos.">
                        @csrf
                        <button class="btn btn-sm btn-peligro">Eliminar</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endsection
