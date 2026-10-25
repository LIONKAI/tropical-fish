<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página no encontrada — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ url('img/logo.png') }}">
    <link rel="stylesheet" href="{{ url('css/estilos.css') }}">
</head>
<body class="login-body">
<div class="card" style="text-align:center; padding:50px; max-width:480px;">
    <h2 style="color:var(--azul-700); font-size:2rem;">404</h2>
    <p class="texto-gris">La página que busca no existe o fue movida.</p>
    <a class="btn btn-primary mt" href="{{ url('/') }}">Volver al panel</a>
</div>
</body>
</html>
