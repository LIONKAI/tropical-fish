@extends('layouts.app')

@section('titulo', 'Editar categoría')
@section('miga')<a href="{{ route('inicio') }}">Inicio</a> / <a href="{{ route('categorias.index') }}">Categorías</a> / <b>Editar {{ $categoria->nombre }}</b>@endsection

@section('contenido')
<div class="tarjeta" style="max-width:520px;">
    <h2>Editar categoría</h2>
    <form method="POST" action="{{ route('categorias.update', $categoria) }}">
        @csrf @method('PUT')
        @include('categorias._campos')
        <div style="display:flex; gap:10px;">
            <button class="btn btn-primario" type="submit">Guardar cambios</button>
            <a class="btn btn-secundario" href="{{ route('categorias.index') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
