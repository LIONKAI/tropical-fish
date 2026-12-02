@extends('layouts.app')

@section('titulo', 'Editar proveedor')
@section('miga'){!! '<a href="'.route('inicio').'">Inicio</a> / <a href="'.route('proveedores.index').'">Proveedores</a> / <b>Editar '.$proveedor->codigo.'</b>' !!}@endsection
@section('contenido')
<div class="tarjeta" style="max-width:520px;">
    <h2>Editar proveedor {{ $proveedor->codigo }}</h2>
    <form method="POST" action="{{ route('proveedores.update', $proveedor) }}" data-form-principal>
        @csrf @method('PUT')
        <div class="campo">
            <label for="nombre">Nombre *</label>
            <input type="text" id="nombre" name="nombre" minlength="2" maxlength="150" data-patron="^[\p{L}\p{N}][\p{L}\p{N} .,'&amp;()/#°+\-]*$" data-msg-patron="Contiene caracteres no permitidos." data-msg-required="Escribe el nombre o razón social." value="{{ old('nombre', $proveedor->nombre) }}" required>
        </div>
        <div class="campo">
            <label for="nit_ci">NIT / CI (único)</label>
            <input type="text" id="nit_ci" name="nit_ci" data-mayusculas data-sin-espacios data-patron="^\d{5,15}(-[0-9A-Z]{1,2})?$" data-msg-patron="Solo dígitos (5 a 15), con complemento opcional (ej. 1234567-1A)." maxlength="20" value="{{ old('nit_ci', $proveedor->nit_ci) }}">
        </div>
        <div class="campo">
            <label for="telefono">Teléfono *</label>
            <input type="text" id="telefono" name="telefono" data-patron="^(\+591)?[2-7]\d{6,7}$" data-limpiar="[\s\-()]" data-msg-patron="Teléfono no válido: 7 u 8 dígitos (ej. 71234567 o 4251234)." inputmode="tel" maxlength="16" data-msg-required="El teléfono es obligatorio." value="{{ old('telefono', $proveedor->telefono) }}" required>
        </div>
        <div class="campo">
            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo" maxlength="100" value="{{ old('correo', $proveedor->correo) }}">
        </div>
        <div class="campo">
            <label for="direccion">Dirección</label>
            <input type="text" id="direccion" name="direccion" maxlength="200" value="{{ old('direccion', $proveedor->direccion) }}">
        </div>
        <div class="campo">
            <label>Tipo de proveedor *</label>
            <div class="opciones-pastilla">
                <label><input type="radio" name="tipo" value="fijo" @checked(old('tipo', $proveedor->tipo) === 'fijo')> Fijo</label>
                <label><input type="radio" name="tipo" value="eventual" @checked(old('tipo', $proveedor->tipo) === 'eventual')> Eventual</label>
            </div>
        </div>
        <div style="display:flex; gap:10px;">
            <button class="btn btn-primario" type="submit">Guardar cambios</button>
            <a class="btn btn-secundario" href="{{ route('proveedores.index') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
