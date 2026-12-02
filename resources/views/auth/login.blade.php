@extends('layouts.auth')

@section('titulo', 'Iniciar sesión')

@section('contenido')
<div class="acceso-dividido">
    <section class="acceso-marca">
        <x-icono n="pez" class="pez-grande" tam="120" />
        <h1>Tropical Fish</h1>
        <p class="sub">Sistema de Gestión de Acuario</p>
        <hr>
        <div class="modulos">
            <span><x-icono n="caja" tam="18" /> Inventario</span>
            <span><x-icono n="carrito" tam="18" /> Ventas</span>
            <span><x-icono n="ondas" tam="18" /> Lotes de peces</span>
            <span><x-icono n="grafico" tam="18" /> Reportes</span>
        </div>
    </section>

    <section class="acceso-formulario">
        <div class="acceso-tarjeta">
            <h2>Iniciar sesión</h2>
            <p class="sub">Ingresa tus credenciales para continuar</p>

            <form method="POST" action="{{ route('login.post') }}" data-form-principal>
                @csrf
                @include('partials.alertas')
                <div class="campo">
                    <label for="usuario"><x-icono n="usuario" /> Usuario</label>
                    <input type="text" id="usuario" name="usuario" value="{{ old('usuario') }}" placeholder="Ej: admin" required autofocus
                           maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false"
                           data-minusculas data-sin-espacios data-msg-required="Ingresa tu nombre de usuario.">
                </div>
                <div class="campo">
                    <label for="password"><x-icono n="candado" /> Contraseña</label>
                    <div class="campo-clave">
                        <input type="password" id="password" name="password" placeholder="••••••••" required maxlength="128"
                               autocomplete="current-password" data-aviso-mayus data-msg-required="Ingresa tu contraseña.">
                        <button type="button" class="ver-clave" data-ver-clave="password" aria-label="Mostrar contraseña">Ver</button>
                    </div>
                </div>
                <div class="login-extra">
                    <label class="campo-check"><input type="checkbox" name="recordarme" value="1"> Recordarme</label>
                    <a href="{{ route('recuperar') }}">¿Olvidaste tu contraseña?</a>
                </div>
                <button type="submit" class="btn btn-primario" style="width:100%; justify-content:center;">Ingresar</button>
            </form>

            <p class="pie"><x-icono n="escudo" tam="14" /> Acceso exclusivo para personal autorizado</p>
        </div>
    </section>
</div>
@endsection
