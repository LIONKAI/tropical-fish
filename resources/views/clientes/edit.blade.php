@extends('layouts.app')

@section('titulo', 'Editar cliente')
@section('miga'){!! '<a href="'.route('inicio').'">Inicio</a> / <a href="'.route('clientes.index').'">Clientes</a> / <b>Editar '.$cliente->codigo.'</b>' !!}@endsection
@section('contenido')
<div class="tarjeta" style="max-width:520px;">
    <h2>Editar cliente {{ $cliente->codigo }}</h2>
    <form method="POST" action="{{ route('clientes.update', $cliente) }}" data-form-principal>
        @csrf @method('PUT')
        <div class="campo">
            <label for="nombre">Nombre completo *</label>
            <input type="text" id="nombre" name="nombre" minlength="2" maxlength="150" data-patron="^[\p{L}\p{N}][\p{L}\p{N} .,'&amp;()/#°+\-]*$" data-msg-patron="Contiene caracteres no permitidos." data-msg-required="Escribe el nombre del cliente." value="{{ old('nombre', $cliente->nombre) }}" required>
        </div>
        <div class="campo">
            <label for="ci">CI (único)</label>
            <input type="text" id="ci" name="ci" data-mayusculas data-sin-espacios data-patron="^\d{5,15}(-[0-9A-Z]{1,2})?$" data-msg-patron="Solo dígitos (5 a 15), con complemento opcional (ej. 1234567-1A)." maxlength="20" value="{{ old('ci', $cliente->ci) }}">
        </div>
        <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="text" id="telefono" name="telefono" data-patron="^(\+591)?[2-7]\d{6,7}$" data-limpiar="[\s\-()]" data-msg-patron="Teléfono no válido: 7 u 8 dígitos (ej. 71234567 o 4251234)." inputmode="tel" maxlength="16" value="{{ old('telefono', $cliente->telefono) }}">
        </div>
        <div style="display:flex; gap:10px;">
            <button class="btn btn-primario" type="submit">Guardar cambios</button>
            <a class="btn btn-secundario" href="{{ route('clientes.index') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
