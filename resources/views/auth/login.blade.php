<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ url('img/logo.png') }}">
    <link rel="manifest" href="{{ url('manifest.json') }}">
    <meta name="theme-color" content="#0a3d68">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="{{ url('img/icon-192.png') }}">
    <link rel="stylesheet" href="{{ url('css/estilos.css') }}">
</head>
<body class="login-body">
<div class="login-card">
    <img src="{{ url('img/logo.png') }}" alt="Tropical Fish" class="login-logo">
    <h1>Acuario <span>Tropical Fish</span></h1>
    <p class="login-sub">Sistema de gestión — ingrese su clave de acceso</p>

    @if (session('ok'))
        <div class="alerta alerta-ok">{{ session('ok') }}</div>
    @endif
    @if (session('error'))
        <div class="alerta alerta-error">{{ session('error') }}</div>
    @endif
    @foreach ((array) session('errores', []) as $err)
        <div class="alerta alerta-error">{{ $err }}</div>
    @endforeach

    <form method="post" action="{{ url('login') }}">
        @csrf
        <label for="usuario">Usuario</label>
        <input type="text" id="usuario" name="usuario" required autofocus autocomplete="username">
        <label for="clave">Contraseña</label>
        <input type="password" id="clave" name="clave" required autocomplete="current-password">
        <div class="check-linea">
            <input type="checkbox" id="recordarme" name="recordarme" value="1">
            <label for="recordarme">Recordarme en este dispositivo</label>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Ingresar</button>
    </form>
    <p class="login-pie">
        <a href="{{ url('recuperar-clave') }}">¿Olvidó su contraseña?</a>
    </p>
    <p class="login-pie texto-gris">Acceso exclusivo para personal autorizado del acuario.</p>
</div>
</body>
</html>
