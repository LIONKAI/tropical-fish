{{-- Layout principal: encabezado, menú lateral, mensajes flash y pie. --}}
@php
    $u = auth()->user();
    $esAdmin = $u?->rol === 'administrador';
    $uri = request()->path();
    $activo = fn (string $seg) => str_starts_with($uri, $seg) ? 'activo' : '';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo ?? config('app.name') }} — {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ url('img/logo.png') }}">
    <link rel="manifest" href="{{ url('manifest.json') }}">
    <meta name="theme-color" content="#0a3d68">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Tropical Fish">
    <link rel="apple-touch-icon" href="{{ url('img/icon-192.png') }}">
    <link rel="stylesheet" href="{{ url('css/estilos.css') }}">
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img src="{{ url('img/logo.png') }}" alt="Tropical Fish">
            <span>Tropical Fish<small>Acuario</small></span>
        </div>
        <nav class="menu">
            <a href="{{ url('/') }}" class="{{ $uri === '/' ? 'activo' : '' }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span> Panel
            </a>
            <a href="{{ url('ventas') }}" class="{{ $activo('ventas') }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 3h2l2.4 12h9.8l1.8-9H5.7"/></svg></span> Ventas
            </a>
            <a href="{{ url('productos') }}" class="{{ $activo('productos') }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5.5 12C8 8 12 6 16 6c2.5 0 4.5 2.5 6 6-1.5 3.5-3.5 6-6 6-4 0-8-2-10.5-6z"/><path d="M5.5 12 2 8.5v7z"/><circle cx="16.5" cy="10.5" r="1" fill="currentColor" stroke="none"/></svg></span> Inventario
            </a>
            <a href="{{ url('lotes') }}" class="{{ $activo('lotes') }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 3 7l9 5 9-5-9-5z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5"/></svg></span> Lotes de peces
            </a>
            <a href="{{ url('clientes') }}" class="{{ $activo('clientes') }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span> Clientes
            </a>
            @if ($esAdmin)
            <div class="menu-sep">Administración</div>
            <a href="{{ url('proveedores') }}" class="{{ $activo('proveedores') }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="5" width="14" height="11" rx="1"/><path d="M15 9h4l4 4v3h-8V9z"/><circle cx="6" cy="19" r="1.7"/><circle cx="18" cy="19" r="1.7"/></svg></span> Proveedores
            </a>
            <a href="{{ url('importar') }}" class="{{ $activo('importar') }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg></span> Importar
            </a>
            <a href="{{ url('entradas') }}" class="{{ $activo('entradas') }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 3 7v10l9 5 9-5V7l-9-5z"/><path d="M3.3 7.3 12 12l8.7-4.7"/><path d="M12 12v10"/></svg></span> Entradas
            </a>
            <a href="{{ url('reportes') }}" class="{{ $activo('reportes') }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M8 17v-5M13 17V7M18 17v-8"/></svg></span> Reportes
            </a>
            <a href="{{ url('usuarios') }}" class="{{ $activo('usuarios') }}">
                <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2"/><path d="M17 3.5a4 4 0 0 1 0 7"/><path d="M21.5 21v-2a7 7 0 0 0-3.5-6"/></svg></span> Usuarios
            </a>
            @endif
        </nav>
        <div class="sidebar-foot">
            <span>{{ $u->nombre_completo }}<small>{{ ucfirst($u->rol) }}</small></span>
            <a href="{{ url('logout') }}" class="btn-salir">Salir</a>
        </div>
    </aside>

    <main class="contenido">
        <header class="topbar">
            <button id="menuToggle" class="menu-toggle" aria-label="Menú"><svg viewBox="0 0 24 24" style="width:18px;height:18px;vertical-align:middle"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg></button>
            <h1>{{ $titulo ?? '' }}</h1>
        </header>

        @if (session('ok'))
            <div class="alerta alerta-ok">{!! session('ok') !!}</div>
        @endif
        @if (session('error'))
            <div class="alerta alerta-error">{{ session('error') }}</div>
        @endif
        @foreach ((array) session('errores', []) as $err)
            <div class="alerta alerta-error">{{ $err }}</div>
        @endforeach

        @yield('contenido')

        <footer class="pie">
            Tropical Fish Acuario — Cochabamba &middot; Sistema de gestión v3.0
        </footer>
    </main>
</div>
<script>window.TF_BASE = '{{ url('/') }}/';</script>
<script src="{{ url('js/app.js') }}"></script>
<script>
// Registra el service worker (PWA) si el navegador lo soporta
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register(window.TF_BASE + 'sw.js', { scope: window.TF_BASE }).catch(() => {});
}
</script>
</body>
</html>
