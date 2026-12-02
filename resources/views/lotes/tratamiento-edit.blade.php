@extends('layouts.app')

@section('titulo', 'Editar tratamiento')
@section('miga')<a href="{{ route('inicio') }}">Inicio</a> / <a href="{{ route('lotes.index') }}">Lotes</a> / <a href="{{ route('lotes.show', $lote) }}">{{ $lote->codigo }}</a> / <b>Editar tratamiento</b>@endsection

@section('contenido')
<div class="tarjeta" style="max-width:640px;">
    <h2>Editar tratamiento del lote {{ $lote->codigo }}</h2>
    <form method="POST" action="{{ route('lotes.tratamientos.update', [$lote, $tratamiento]) }}" data-form-principal>
        @csrf @method('PUT')
        <div class="fila">
            <div class="campo">
                <label for="fecha_inicio">Fecha inicio *</label>
                <input type="date" id="fecha_inicio" name="fecha_inicio" max="{{ now()->toDateString() }}" data-no-futuro value="{{ old('fecha_inicio', $tratamiento->fecha_inicio->toDateString()) }}" required>
            </div>
            <div class="campo">
                <label for="fecha_fin">Fecha fin</label>
                <input type="date" id="fecha_fin" name="fecha_fin" data-despues-de="fecha_inicio" data-msg-despues="La fecha de fin no puede ser anterior a la de inicio." value="{{ old('fecha_fin', $tratamiento->fecha_fin?->toDateString()) }}">
            </div>
        </div>
        <div class="fila">
            <div class="campo">
                <label for="producto">Producto aplicado *</label>
                <input type="text" id="producto" name="producto" maxlength="150" data-msg-required="Indica el producto aplicado." value="{{ old('producto', $tratamiento->producto) }}" required>
            </div>
            <div class="campo">
                <label for="dosis">Dosis</label>
                <input type="text" id="dosis" name="dosis" maxlength="100" value="{{ old('dosis', $tratamiento->dosis) }}">
            </div>
        </div>
        <div class="campo">
            <label for="sintomas">Síntomas</label>
            <input type="text" id="sintomas" name="sintomas" value="{{ old('sintomas', $tratamiento->sintomas) }}">
        </div>
        <div class="campo">
            <label for="observaciones">Observaciones</label>
            <input type="text" id="observaciones" name="observaciones" value="{{ old('observaciones', $tratamiento->observaciones) }}">
        </div>
        <div style="display:flex; gap:10px;">
            <button class="btn btn-primario" type="submit">Guardar cambios</button>
            <a class="btn btn-secundario" href="{{ route('lotes.show', $lote) }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
