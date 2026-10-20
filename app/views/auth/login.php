<?php $url = fn(string $r = '') => $this->router->url($r); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — <?= APP_NAME ?></title>
    <link rel="icon" type="image/png" href="<?= $url('img/logo.png') ?>">
    <link rel="manifest" href="<?= $url('manifest.json') ?>">
    <meta name="theme-color" content="#0a3d68">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="<?= $url('img/icon-192.png') ?>">
    <link rel="stylesheet" href="<?= $url('css/estilos.css') ?>">
</head>
<body class="login-body">
<div class="login-card">
    <img src="<?= $url('img/logo.png') ?>" alt="Tropical Fish" class="login-logo">
    <h1>Acuario <span>Tropical Fish</span></h1>
    <p class="login-sub">Sistema de gestión — ingrese su clave de acceso</p>

    <?php foreach (Session::obtenerFlash() as $f): ?>
        <div class="alerta alerta-<?= $f['tipo'] === 'error' ? 'error' : 'ok' ?>">
            <?= htmlspecialchars($f['mensaje']) ?>
        </div>
    <?php endforeach; ?>

    <form method="post" action="<?= $url('login') ?>">
        <label for="usuario">Usuario</label>
        <input type="text" id="usuario" name="usuario" required autofocus autocomplete="username">
        <label for="clave">Contraseña</label>
        <input type="password" id="clave" name="clave" required autocomplete="current-password">
        <button type="submit" class="btn btn-primary btn-block">Ingresar</button>
    </form>
</div>
</body>
</html>
