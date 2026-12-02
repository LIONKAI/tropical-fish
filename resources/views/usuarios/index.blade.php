@extends('layouts.app')

@section('titulo', 'Usuarios')
@section('miga'){!! '<a href="'.route('inicio').'">Inicio</a> / <b>Usuarios</b>' !!}@endsection
@section('contenido')
<div class="encabezado-pagina">
    <h1>Usuarios del sistema</h1>
    <a class="btn btn-secundario" href="{{ route('usuarios.sesiones') }}"><x-icono n="historial" tam="15" /> Ver sesiones</a>
</div>

@if($solicitudes->count())
<div class="tarjeta">
    <h2>Solicitudes de restablecimiento de clave</h2>
    <table class="tabla">
        <thead><tr><th>Usuario</th><th>Nombre</th><th>Solicitado</th><th class="acciones">Acción</th></tr></thead>
        <tbody>
            @foreach($solicitudes as $s)
            <tr>
                <td><b>{{ $s->usuario->usuario }}</b></td>
                <td>{{ $s->usuario->nombre }}</td>
                <td>{{ $s->created_at->format('d/m/Y H:i') }}</td>
                <td class="acciones">
                    <form class="acciones-form" method="POST" action="{{ route('usuarios.restablecer', $s->usuario) }}" data-confirm="¿Generar una clave temporal para {{ $s->usuario->usuario }}?">
                        @csrf
                        <button class="btn btn-sm btn-primario">Restablecer clave</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<div class="grid-2" style="grid-template-columns: 7fr 4fr;">
    <div class="tarjeta tabla-responsive">
        <table class="tabla">
            <thead><tr><th>Código</th><th>CI</th><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th class="acciones">Acciones</th></tr></thead>
            <tbody>
                @foreach($usuarios as $u)
                <tr>
                    <td><b>{{ $u->codigo }}</b></td>
                    <td>{{ $u->ci }}</td>
                    <td>{{ $u->nombre }}</td>
                    <td>{{ $u->usuario }}</td>
                    <td><span class="badge badge-{{ $u->rol === 'administrador' ? 'admin' : 'vendedor' }}">{{ $u->rol === 'administrador' ? 'Admin.' : 'Vendedor' }}</span></td>
                    <td><span class="badge badge-{{ $u->estado }}">{{ ucfirst($u->estado) }}</span></td>
                    <td class="acciones">
                        <a class="btn btn-sm btn-secundario btn-icono" href="{{ route('usuarios.edit', $u) }}" title="Editar" aria-label="Editar"><x-icono n="editar" /></a>
                        <form class="acciones-form" method="POST" action="{{ route('usuarios.restablecer', $u) }}" data-confirm="¿Generar una clave temporal para {{ $u->usuario }}?">
                            @csrf
                            <button class="btn btn-sm btn-secundario btn-icono" title="Restablecer clave" aria-label="Restablecer clave"><x-icono n="llave" /></button>
                        </form>
                        <form class="acciones-form" method="POST" action="{{ route($u->estado === 'activo' ? 'usuarios.desactivar' : 'usuarios.reactivar', $u) }}">
                            @csrf
                            <button class="btn btn-sm btn-secundario btn-icono" title="{{ $u->estado === 'activo' ? 'Desactivar' : 'Reactivar' }}" aria-label="{{ $u->estado === 'activo' ? 'Desactivar' : 'Reactivar' }}">@if($u->estado === 'activo')<x-icono n="desactivar" />@else<x-icono n="reactivar" />@endif</button>
                        </form>
                        <form class="acciones-form" method="POST" action="{{ route('usuarios.destroy', $u) }}" data-confirm="¿Eliminar al usuario {{ $u->usuario }}? Solo si no tiene ventas ni sesiones.">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-peligro btn-icono" title="Eliminar" aria-label="Eliminar"><x-icono n="eliminar" /></button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="leyenda"><span><x-icono n="editar" /> Editar</span><span><x-icono n="llave" /> Restablecer clave</span><span><x-icono n="desactivar" /> Desactivar</span><span><x-icono n="reactivar" /> Reactivar</span><span><x-icono n="eliminar" /> Eliminar (solo sin ventas ni sesiones)</span></div>
        <p class="ayuda" style="margin-top:12px;">No se puede desactivar ni eliminar al último administrador activo.</p>
    </div>

    <div class="tarjeta">
        <h2><x-icono n="usuario-mas" tam="18" /> Nuevo usuario <span class="codigo-auto">{{ $proximoCodigo }} (auto)</span></h2>
        <form method="POST" action="{{ route('usuarios.store') }}" autocomplete="off" data-form-principal>
            @csrf
            {{-- Señuelo: algunos navegadores ignoran autocomplete=off y rellenan el primer par usuario/clave --}}
            <div class="senuelo" aria-hidden="true"><input type="text" name="_senuelo_u" tabindex="-1" autocomplete="username"><input type="password" name="_senuelo_c" tabindex="-1" autocomplete="current-password"></div>
            <div class="campo">
                <label for="nombre">Nombre completo *</label>
                <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" placeholder="Nombre y apellido"
                       required minlength="5" maxlength="150" autocomplete="off"
                       data-patron="^\p{L}+(?:[ '.\-]\p{L}+)+$" data-msg-patron="Escribe nombre y apellido usando solo letras (ej. Ana Pérez)."
                       data-msg-required="Escribe el nombre completo.">
            </div>
            <div class="campo">
                <label for="usuario">Usuario *</label>
                <input type="text" id="usuario" name="usuario" value="{{ old('usuario') }}" placeholder="Ej: vendedor3"
                       required minlength="4" maxlength="20" autocomplete="off" autocapitalize="none" spellcheck="false"
                       data-lpignore="true" data-minusculas data-sin-espacios data-patron="^[a-z][a-z0-9._]*$"
                       data-msg-patron="Debe empezar con una letra; solo minúsculas, números, punto o guion bajo (sin tildes)."
                       data-msg-required="Elige un nombre de usuario.">
                <div class="ayuda">4 a 20 caracteres, sin espacios. Se usa para iniciar sesión.</div>
            </div>
            @include('partials.campos-clave')
            <div class="campo">
                <label>Rol *</label>
                <div class="opciones-pastilla">
                    <label><input type="radio" name="rol" value="vendedor" @checked(old('rol', 'vendedor') === 'vendedor')> Vendedor</label>
                    <label><input type="radio" name="rol" value="administrador" @checked(old('rol') === 'administrador')> Administrador</label>
                </div>
            </div>
            <div class="campo">
                <label for="ci">CI (único) *</label>
                <input type="text" id="ci" name="ci" value="{{ old('ci') }}" placeholder="Ej: 7654321"
                       required maxlength="13" autocomplete="off" data-mayusculas data-sin-espacios
                       data-patron="^\d{5,10}(-[0-9A-Z]{1,2})?$" data-msg-patron="De 5 a 10 dígitos, con complemento opcional (ej. 1234567-1A)."
                       data-msg-required="Ingresa el CI.">
            </div>
            <button class="btn btn-primario" type="submit" style="width:100%; justify-content:center;"><x-icono n="guardar" tam="15" /> Guardar usuario</button>
        </form>
    </div>
</div>
@endsection
