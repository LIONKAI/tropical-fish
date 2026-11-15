<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ url('img/logo.png') }}">
    <meta name="theme-color" content="#0a3d68">
    <link rel="stylesheet" href="{{ url('css/estilos.css') }}">
</head>
<body class="login-body">
<div class="login-card">
    <img src="{{ url('img/logo.png') }}" alt="Tropical Fish" class="login-logo">
    <h1>Recuperar <span>contraseña</span></h1>
    <p class="login-sub">Ingrese su usuario; el administrador le asignará una clave temporal.</p>

    @if (session('ok'))
        <div class="alerta alerta-ok">{{ session('ok') }}</div>
    @endif
    @if (session('error'))
        <div class="alerta alerta-error">{{ session('error') }}</div>
    @endif

    <form method="post" action="{{ url('recuperar-clave') }}">
        @csrf
        <label for="usuario">Nombre de usuario</label>
        <input type="text" id="usuario" name="usuario" required autofocus autocomplete="username">
        <button type="submit" class="btn btn-primary btn-block">Solicitar restablecimiento</button>
    </form>
    <p class="login-pie"><a href="{{ url('login') }}">← Volver al inicio de sesión</a></p>
</div>
</body>
</html>
