@extends('layouts.app')

@section('contenido')
@php $editar = $pr !== null; @endphp
<div class="card">
    <div class="card-head"><h2>{{ $editar ? 'Editar proveedor' : 'Registrar proveedor' }}</h2></div>
    <form method="post" action="{{ url($editar ? "proveedores/actualizar/{$pr->id_proveedor}" : 'proveedores/guardar') }}">
        @csrf
        <div class="fila">
            <div>
                <label for="nit">NIT / CI</label>
                <input type="text" id="nit" name="nit"
                       value="{{ $pr->nit ?? '' }}" placeholder="Número de NIT o CI">
            </div>
            <div>
                <label for="nombre">Nombre / Razón social *</label>
                <input type="text" id="nombre" name="nombre" required
                       value="{{ $pr->nombre ?? '' }}">
            </div>
            <div>
                <label for="tipo">Tipo *</label>
                <select id="tipo" name="tipo">
                    <option value="fijo"     {{ ($pr->tipo ?? '') === 'fijo' ? 'selected' : '' }}>Fijo</option>
                    <option value="eventual" {{ ($pr->tipo ?? 'eventual') === 'eventual' ? 'selected' : '' }}>Eventual</option>
                </select>
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="contacto">Persona de contacto</label>
                <input type="text" id="contacto" name="contacto"
                       value="{{ $pr->contacto ?? '' }}">
            </div>
            <div>
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono"
                       value="{{ $pr->telefono ?? '' }}">
            </div>
            <div>
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email"
                       value="{{ $pr->email ?? '' }}">
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion"
                       value="{{ $pr->direccion ?? '' }}">
            </div>
        </div>
        @if ($editar)
            <p class="texto-gris">Código: <strong>{{ $pr->codigo }}</strong></p>
        @endif
        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Guardar</button>
            <a class="btn" href="{{ url('proveedores') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
