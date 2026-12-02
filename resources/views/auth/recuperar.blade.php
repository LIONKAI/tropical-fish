@extends('layouts.auth')

@section('titulo', 'Recuperar contraseña')

@section('contenido')
<div class="acceso-simple">
    <div class="marca-superior"><x-icono n="pez" tam="30" /> Tropical Fish</div>

    <div class="acceso-tarjeta">
        <x-icono n="llave" class="icono-llave" tam="46" />
        <h2>Recuperar contraseña</h2>
        <p class="sub">Ingresa tu nombre de usuario. El administrador recibirá la solicitud para restablecer tu clave de acceso.</p>

        <form method="POST" action="{{ route('recuperar.post') }}" data-form-principal>
            @csrf
            @include('partials.alertas')
            <div class="campo">
                <label for="usuario"><x-icono n="usuario" /> Usuario</label>
                <input type="text" id="usuario" name="usuario" value="{{ old('usuario') }}" placeholder="Ej: vendedor1" required autofocus
                       maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false"
                       data-minusculas data-sin-espacios data-msg-required="Ingresa tu nombre de usuario.">
            </div>
            <button type="submit" class="btn btn-primario" style="width:100%; justify-content:center;">Enviar solicitud</button>
        </form>

        <p class="pie"><a href="{{ route('login') }}"><x-icono n="volver" tam="14" /> Volver al inicio de sesión</a></p>
    </div>
</div>
@endsection
