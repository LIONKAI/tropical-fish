@extends('layouts.app')

@section('titulo', 'Editar usuario')
@section('miga'){!! '<a href="'.route('inicio').'">Inicio</a> / <a href="'.route('usuarios.index').'">Usuarios</a> / <b>Editar '.$usuario->codigo.'</b>' !!}@endsection
@section('contenido')
<div class="tarjeta" style="max-width:520px;">
    <h2>Editar usuario {{ $usuario->codigo }}</h2>
    <form method="POST" action="{{ route('usuarios.update', $usuario) }}" autocomplete="off" data-form-principal>
        @csrf @method('PUT')
            {{-- Señuelo: algunos navegadores ignoran autocomplete=off y rellenan el primer par usuario/clave --}}
            <div class="senuelo" aria-hidden="true"><input type="text" name="_senuelo_u" tabindex="-1" autocomplete="username"><input type="password" name="_senuelo_c" tabindex="-1" autocomplete="current-password"></div>
        <div class="campo">
            <label for="nombre">Nombre completo *</label>
            <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $usuario->nombre) }}"
                       required minlength="5" maxlength="150" autocomplete="off"
                       data-patron="^\p{L}+(?:[ '.\-]\p{L}+)+$" data-msg-patron="Escribe nombre y apellido usando solo letras (ej. Ana Pérez)."
                       data-msg-required="Escribe el nombre completo.">
        </div>
        <div class="campo">
            <label for="ci">CI (único) *</label>
            <input type="text" id="ci" name="ci" value="{{ old('ci', $usuario->ci) }}"
                       required maxlength="13" autocomplete="off" data-mayusculas data-sin-espacios
                       data-patron="^\d{5,10}(-[0-9A-Z]{1,2})?$" data-msg-patron="De 5 a 10 dígitos, con complemento opcional (ej. 1234567-1A)."
                       data-msg-required="Ingresa el CI.">
        </div>
        <div class="campo">
            <label for="usuario">Usuario *</label>
            <input type="text" id="usuario" name="usuario" value="{{ old('usuario', $usuario->usuario) }}"
                       required minlength="4" maxlength="20" autocomplete="off" autocapitalize="none" spellcheck="false"
                       data-lpignore="true" data-minusculas data-sin-espacios data-patron="^[a-z][a-z0-9._]*$"
                       data-msg-patron="Debe empezar con una letra; solo minúsculas, números, punto o guion bajo (sin tildes)."
                       data-msg-required="Elige un nombre de usuario.">
        </div>
        @include('partials.campos-clave', ['editar' => true])
        <div class="campo">
            <label>Rol *</label>
            <div class="opciones-pastilla">
                <label><input type="radio" name="rol" value="vendedor" @checked(old('rol', $usuario->rol) === 'vendedor') @disabled($usuario->id === auth()->id())> Vendedor</label>
                <label><input type="radio" name="rol" value="administrador" @checked(old('rol', $usuario->rol) === 'administrador')> Administrador</label>
            </div>
            @if($usuario->id === auth()->id())
                <input type="hidden" name="rol" value="administrador">
                <div class="ayuda">No puedes cambiar tu propio rol.</div>
            @endif
        </div>
        <div style="display:flex; gap:10px;">
            <button class="btn btn-primario" type="submit">Guardar cambios</button>
            <a class="btn btn-secundario" href="{{ route('usuarios.index') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
