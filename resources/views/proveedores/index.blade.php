@extends('layouts.app')

@section('titulo', 'Proveedores')
@section('miga'){!! '<a href="'.route('inicio').'">Inicio</a> / <b>Proveedores</b>' !!}@endsection
@section('contenido')
<div class="encabezado-pagina">
    <h1>Proveedores</h1>
</div>

<div class="tarjeta">
    <form method="GET" action="{{ route('proveedores.index') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar proveedor" style="flex:2; min-width:180px; padding:9px 12px; border:1px solid var(--borde); border-radius:7px;">
        <input type="hidden" name="tipo" value="{{ request('tipo') }}">
        <div class="segmentado" aria-label="Filtrar por tipo">
            @foreach(['' => 'Todos', 'fijo' => 'Fijos', 'eventual' => 'Eventuales'] as $valor => $texto)
            <a href="{{ request()->fullUrlWithQuery(['tipo' => $valor ?: null, 'page' => null]) }}" class="{{ (string) request('tipo') === $valor ? 'activo' : '' }}">{{ $texto }}</a>
            @endforeach
        </div>
        <button class="btn btn-secundario" type="submit">Filtrar</button>
    </form>
</div>

<div class="grid-2" style="grid-template-columns: 3fr 2fr;">
    <div class="tarjeta tabla-responsive">
        <table class="tabla">
            <thead>
                <tr><th>Código</th><th>NIT / CI</th><th>Nombre</th><th>Teléfono</th><th>Tipo</th><th>Estado</th><th class="acciones">Acciones</th></tr>
            </thead>
            <tbody>
                @forelse($proveedores as $p)
                <tr>
                    <td><a href="{{ route('proveedores.show', $p) }}"><b>{{ $p->codigo }}</b></a></td>
                    <td>{{ $p->nit_ci ?? '—' }}</td>
                    <td>{{ $p->nombre }}</td>
                    <td>{{ $p->telefono }}</td>
                    <td><span class="badge badge-{{ $p->tipo }}">{{ ucfirst($p->tipo) }}</span></td>
                    <td><span class="badge badge-{{ $p->estado }}">{{ ucfirst($p->estado) }}</span></td>
                    <td class="acciones">
                        <a class="btn btn-sm btn-secundario btn-icono" href="{{ route('proveedores.show', $p) }}" title="Ver" aria-label="Ver"><x-icono n="ver" /></a>
                        <a class="btn btn-sm btn-secundario btn-icono" href="{{ route('proveedores.edit', $p) }}" title="Editar" aria-label="Editar"><x-icono n="editar" /></a>
                        <form class="acciones-form" method="POST" action="{{ route('proveedores.estado', $p) }}">
                            @csrf
                            <button class="btn btn-sm btn-secundario btn-icono" title="{{ $p->estado === 'activo' ? 'Desactivar' : 'Reactivar' }}" aria-label="{{ $p->estado === 'activo' ? 'Desactivar' : 'Reactivar' }}">@if($p->estado === 'activo')<x-icono n="desactivar" />@else<x-icono n="reactivar" />@endif</button>
                        </form>
                        <form class="acciones-form" method="POST" action="{{ route('proveedores.destroy', $p) }}" data-confirm="¿Eliminar el proveedor {{ $p->codigo }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-peligro btn-icono" title="Eliminar" aria-label="Eliminar"><x-icono n="eliminar" /></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="vacio">No se encontraron proveedores</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="paginacion">{{ $proveedores->links() }}</div>
        <div class="leyenda"><span><x-icono n="ver" /> Ver</span><span><x-icono n="editar" /> Editar</span><span><x-icono n="desactivar" /> Desactivar</span><span><x-icono n="reactivar" /> Reactivar</span><span><x-icono n="eliminar" /> Eliminar (solo sin productos ni entradas)</span></div>
    </div>

    <div class="tarjeta">
        <h2><x-icono n="mas" tam="18" /> Nuevo proveedor <span class="codigo-auto">{{ $proximoCodigo }} (auto)</span></h2>
        <form method="POST" action="{{ route('proveedores.store') }}" data-form-principal>
            @csrf
            <div class="campo">
                <label for="nombre">Nombre *</label>
                <input type="text" id="nombre" name="nombre" minlength="2" maxlength="150" data-patron="^[\p{L}\p{N}][\p{L}\p{N} .,'&amp;()/#°+\-]*$" data-msg-patron="Contiene caracteres no permitidos." data-msg-required="Escribe el nombre o razón social." value="{{ old('nombre') }}" placeholder="Razón social o nombre" required>
            </div>
            <div class="campo">
                <label for="telefono">Teléfono *</label>
                <input type="text" id="telefono" name="telefono" data-patron="^(\+591)?[2-7]\d{6,7}$" data-limpiar="[\s\-()]" data-msg-patron="Teléfono no válido: 7 u 8 dígitos (ej. 71234567 o 4251234)." inputmode="tel" maxlength="16" data-msg-required="El teléfono es obligatorio." value="{{ old('telefono') }}" placeholder="Ej: 70712345" required>
            </div>
            <div class="campo">
                <label for="correo">Correo</label>
                <input type="email" id="correo" name="correo" maxlength="100" value="{{ old('correo') }}" placeholder="correo@proveedor.com">
            </div>
            <div class="campo">
                <label for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion" maxlength="200" value="{{ old('direccion') }}" placeholder="Dirección">
            </div>
            <div class="campo">
                <label for="nit_ci">NIT / CI (único)</label>
                <input type="text" id="nit_ci" name="nit_ci" data-mayusculas data-sin-espacios data-patron="^\d{5,15}(-[0-9A-Z]{1,2})?$" data-msg-patron="Solo dígitos (5 a 15), con complemento opcional (ej. 1234567-1A)." maxlength="20" value="{{ old('nit_ci') }}" placeholder="Ej: 1020304050">
            </div>
            <div class="campo">
                <label>Tipo de proveedor *</label>
                <div class="opciones-pastilla">
                    <label><input type="radio" name="tipo" value="fijo" @checked(old('tipo', 'fijo') === 'fijo')> Fijo</label>
                    <label><input type="radio" name="tipo" value="eventual" @checked(old('tipo') === 'eventual')> Eventual</label>
                </div>
            </div>
            <button class="btn btn-primario" type="submit" style="width:100%; justify-content:center;"><x-icono n="guardar" tam="15" /> Guardar proveedor</button>
        </form>
    </div>
</div>
@endsection
