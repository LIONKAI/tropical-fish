<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error del sistema — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ url('img/logo.png') }}">
    <link rel="stylesheet" href="{{ url('css/estilos.css') }}">
</head>
<body class="login-body">
<div class="card" style="text-align:center; padding:50px; max-width:480px;">
    <h2 style="color:var(--error); font-size:2rem;">Error del sistema</h2>
    <p class="texto-gris">Ocurrió un problema inesperado. Intente de nuevo en unos momentos;
        si el problema continúa, avise al administrador.</p>
    <a class="btn btn-primary mt" href="{{ url('/') }}">Volver al panel</a>
</div>
</body>
</html>
