@extends('layouts.app')

@section('titulo', 'Categorías')
@section('miga')<a href="{{ route('inicio') }}">Inicio</a> / <a href="{{ route('productos.index') }}">Productos</a> / <b>Categorías</b>@endsection

@section('contenido')
<div class="encabezado-pagina">
    <h1>Categorías de productos</h1>
    <a class="btn btn-secundario" href="{{ route('productos.index') }}"><x-icono n="volver" tam="15" /> Volver a productos</a>
</div>

<div class="tarjeta">
    <form method="GET" action="{{ route('categorias.index') }}" style="display:flex; gap:10px; align-items:center;">
        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar categoría" style="flex:2; min-width:180px; padding:9px 12px; border:1px solid var(--borde); border-radius:7px;">
        <button class="btn btn-secundario" type="submit">Buscar</button>
    </form>
</div>

<div class="grid-2" style="grid-template-columns: 3fr 2fr;">
    <div class="tarjeta tabla-responsive">
        <table class="tabla">
            <thead><tr><th>Nombre</th><th>Descripción</th><th>Por lotes</th><th>Productos</th><th class="acciones">Acciones</th></tr></thead>
            <tbody>
                @forelse($categorias as $c)
                <tr>
                    <td><b>{{ $c->nombre }}</b></td>
                    <td>{{ $c->descripcion ?? '—' }}</td>
                    <td>@if($c->maneja_lotes)<span class="badge badge-activo">Sí</span>@else<span class="badge badge-inactivo">No</span>@endif</td>
                    <td>{{ $c->productos_count }}</td>
                    <td class="acciones">
                        <a class="btn btn-sm btn-secundario btn-icono" href="{{ route('categorias.edit', $c) }}" title="Editar" aria-label="Editar"><x-icono n="editar" /></a>
                        <form class="acciones-form" method="POST" action="{{ route('categorias.destroy', $c) }}" data-confirm="¿Eliminar la categoría {{ $c->nombre }}?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-peligro btn-icono" @disabled($c->productos_count > 0) title="{{ $c->productos_count > 0 ? 'Tiene productos asociados' : 'Eliminar' }}" aria-label="Eliminar"><x-icono n="eliminar" /></button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="vacio">Sin categorías registradas</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="paginacion">{{ $categorias->links() }}</div>
        <div class="leyenda"><span><x-icono n="editar" /> Editar</span><span><x-icono n="eliminar" /> Eliminar (solo sin productos)</span></div>
        <p style="color:var(--texto-suave); font-size:12.5px; margin-top:10px;">Solo se pueden eliminar las categorías sin productos. Las categorías «por lotes» habilitan el registro de lotes de peces.</p>
    </div>

    <div class="tarjeta">
        <h2><x-icono n="etiqueta" tam="18" /> Nueva categoría</h2>
        <form method="POST" action="{{ route('categorias.store') }}">
            @csrf
            @include('categorias._campos', ['categoria' => null])
            <button class="btn btn-primario" type="submit" style="width:100%; justify-content:center;">Guardar categoría</button>
        </form>
    </div>
</div>
@endsection
