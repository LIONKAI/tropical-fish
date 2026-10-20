<?php
/** Layout principal: encabezado, menú lateral, mensajes flash y pie. */
$u = Session::usuario();
$esAdmin = Session::esAdmin();
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
$activo = function (string $seg) use ($uri) {
    return str_contains($uri, '/' . $seg) ? 'activo' : '';
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo ?? APP_NAME) ?> — <?= APP_NAME ?></title>
    <link rel="icon" type="image/png" href="<?= $url('img/logo.png') ?>">
    <link rel="manifest" href="<?= $url('manifest.json') ?>">
    <meta name="theme-color" content="#0a3d68">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Tropical Fish">
    <link rel="apple-touch-icon" href="<?= $url('img/icon-192.png') ?>">
    <link rel="stylesheet" href="<?= $url('css/estilos.css') ?>">
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img src="<?= $url('img/logo.png') ?>" alt="Tropical Fish">
            <span>Tropical Fish<small>Acuario</small></span>
        </div>
        <nav class="menu">
            <a href="<?= $url('') ?>" class="<?= $uri === $url('') || $uri === $url('') . '/' ? 'activo' : '' ?>">
                <span class="ico">&#9670;</span> Panel
            </a>
            <a href="<?= $url('ventas') ?>" class="<?= $activo('ventas') ?>">
                <span class="ico">&#128184;</span> Ventas
            </a>
            <a href="<?= $url('productos') ?>" class="<?= $activo('productos') ?>">
                <span class="ico">&#128032;</span> Inventario
            </a>
            <a href="<?= $url('lotes') ?>" class="<?= $activo('lotes') ?>">
                <span class="ico">&#127758;</span> Lotes de peces
            </a>
            <a href="<?= $url('clientes') ?>" class="<?= $activo('clientes') ?>">
                <span class="ico">&#128100;</span> Clientes
            </a>
            <?php if ($esAdmin): ?>
            <div class="menu-sep">Administración</div>
            <a href="<?= $url('proveedores') ?>" class="<?= $activo('proveedores') ?>">
                <span class="ico">&#128666;</span> Proveedores
            </a>
            <a href="<?= $url('entradas') ?>" class="<?= $activo('entradas') ?>">
                <span class="ico">&#128230;</span> Entradas
            </a>
            <a href="<?= $url('reportes') ?>" class="<?= $activo('reportes') ?>">
                <span class="ico">&#128202;</span> Reportes
            </a>
            <a href="<?= $url('usuarios') ?>" class="<?= $activo('usuarios') ?>">
                <span class="ico">&#128273;</span> Usuarios
            </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-foot">
            <span><?= htmlspecialchars($u['nombre']) ?><small><?= ucfirst($u['rol']) ?></small></span>
            <a href="<?= $url('logout') ?>" class="btn-salir">Salir</a>
        </div>
    </aside>

    <main class="contenido">
        <header class="topbar">
            <button id="menuToggle" class="menu-toggle" aria-label="Menú">&#9776;</button>
            <h1><?= htmlspecialchars($titulo ?? '') ?></h1>
        </header>

        <?php foreach (Session::obtenerFlash() as $f): ?>
            <div class="alerta alerta-<?= $f['tipo'] === 'error' ? 'error' : 'ok' ?>">
                <?= htmlspecialchars($f['mensaje']) ?>
            </div>
        <?php endforeach; ?>

        <?php require $vistaRuta; ?>

        <footer class="pie">
            Tropical Fish Acuario — Cochabamba &middot; Sistema de gestión v<?= APP_VERSION ?>
        </footer>
    </main>
</div>
<script>window.TF_BASE = '<?= $url('') ?>';</script>
<script src="<?= $url('js/app.js') ?>"></script>
<script>
// Registra el service worker (PWA) si el navegador lo soporta
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register(window.TF_BASE + 'sw.js', { scope: window.TF_BASE }).catch(() => {});
}
</script>
</body>
</html>
