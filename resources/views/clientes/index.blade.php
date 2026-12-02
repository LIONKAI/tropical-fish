@extends('layouts.app')

@section('titulo', 'Clientes')
@section('miga'){!! '<a href="'.route('inicio').'">Inicio</a> / <b>Clientes</b>' !!}@endsection
@section('contenido')
<div class="encabezado-pagina">
    <h1>Clientes</h1>
</div>

<div class="tarjeta">
    <form method="GET" action="{{ route('clientes.index') }}" style="display:flex; gap:10px; align-items:center;">
        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar por nombre, CI o código" style="flex:2; min-width:180px; padding:9px 12px; border:1px solid var(--borde); border-radius:7px;">
        <button class="btn btn-secundario" type="submit">Buscar</button>
    </form>
</div>

<div class="grid-2" style="grid-template-columns: 3fr 2fr;">
    <div class="tarjeta tabla-responsive">
        <table class="tabla">
            <thead><tr><th>Código</th><th>CI</th><th>Nombre</th><th>Teléfono</th><th>Ventas</th><th>Estado</th><th class="acciones">Acciones</th></tr></thead>
            <tbody>
                @forelse($clientes as $c)
                <tr>
                    <td><b>{{ $c->codigo }}</b></td>
                    <td>{{ $c->ci ?? '—' }}</td>
                    <td>{{ $c->nombre }}</td>
                    <td>{{ $c->telefono ?? '—' }}</td>
                    <td>{{ $c->ventas_count }}</td>
                    <td><span class="badge badge-{{ $c->estado }}">{{ ucfirst($c->estado) }}</span></td>
                    <td class="acciones">
                        <a class="btn btn-sm btn-secundario btn-icono" href="{{ route('clientes.edit', $c) }}" title="Editar" aria-label="Editar"><x-icono n="editar" /></a>
                        <form class="acciones-form" method="POST" action="{{ route('clientes.estado', $c) }}">
                            @csrf
                            <button class="btn btn-sm btn-secundario btn-icono" title="{{ $c->estado === 'activo' ? 'Desactivar' : 'Reactivar' }}" aria-label="{{ $c->estado === 'activo' ? 'Desactivar' : 'Reactivar' }}">@if($c->estado === 'activo')<x-icono n="desactivar" />@else<x-icono n="reactivar" />@endif</button>
                        </form>
                        @if(auth()->user()->esAdministrador())
                        <form class="acciones-form" method="POST" action="{{ route('clientes.destroy', $c) }}" data-confirm="¿Eliminar al cliente {{ $c->codigo }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-peligro btn-icono" @disabled($c->ventas_count > 0) title="{{ $c->ventas_count > 0 ? 'Tiene ventas registradas: solo se puede desactivar' : 'Eliminar' }}" aria-label="Eliminar"><x-icono n="eliminar" /></button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="vacio">Sin clientes registrados</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="paginacion">{{ $clientes->links() }}</div>
        <div class="leyenda"><span><x-icono n="editar" /> Editar</span><span><x-icono n="desactivar" /> Desactivar</span><span><x-icono n="reactivar" /> Reactivar</span><span><x-icono n="eliminar" /> Eliminar (solo sin ventas)</span></div>
    </div>

    <div class="tarjeta">
        <h2><x-icono n="usuario-mas" tam="18" /> Nuevo cliente <span class="codigo-auto">{{ $proximoCodigo }} (auto)</span></h2>
        <form method="POST" action="{{ route('clientes.store') }}" data-form-principal>
            @csrf
            <div class="campo">
                <label for="nombre">Nombre completo *</label>
                <input type="text" id="nombre" name="nombre" minlength="2" maxlength="150" data-patron="^[\p{L}\p{N}][\p{L}\p{N} .,'&amp;()/#°+\-]*$" data-msg-patron="Contiene caracteres no permitidos." data-msg-required="Escribe el nombre del cliente." value="{{ old('nombre') }}" placeholder="Nombre y apellido" required>
            </div>
            <div class="campo">
                <label for="ci">CI (único)</label>
                <input type="text" id="ci" name="ci" data-mayusculas data-sin-espacios data-patron="^\d{5,15}(-[0-9A-Z]{1,2})?$" data-msg-patron="Solo dígitos (5 a 15), con complemento opcional (ej. 1234567-1A)." maxlength="20" value="{{ old('ci') }}" placeholder="Ej: 8912345">
            </div>
            <div class="campo">
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" data-patron="^(\+591)?[2-7]\d{6,7}$" data-limpiar="[\s\-()]" data-msg-patron="Teléfono no válido: 7 u 8 dígitos (ej. 71234567 o 4251234)." inputmode="tel" maxlength="16" value="{{ old('telefono') }}" placeholder="Ej: 70712345">
            </div>
            <button class="btn btn-primario" type="submit" style="width:100%; justify-content:center;">Guardar cliente</button>
        </form>
    </div>
</div>
@endsection
