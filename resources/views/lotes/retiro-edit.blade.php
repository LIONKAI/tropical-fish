@extends('layouts.app')

@section('titulo', 'Editar retiro')
@section('miga')<a href="{{ route('inicio') }}">Inicio</a> / <a href="{{ route('lotes.index') }}">Lotes</a> / <a href="{{ route('lotes.show', $lote) }}">{{ $lote->codigo }}</a> / <b>Editar retiro</b>@endsection

@section('contenido')
<div class="tarjeta" style="max-width:560px;">
    <h2>Editar retiro del lote {{ $lote->codigo }}</h2>
    <p style="color:var(--texto-suave); font-size:13px; margin-bottom:14px;">
        Registrado el {{ $retiro->fecha->format('d/m/Y H:i') }} por {{ $retiro->usuario->usuario }}.
        Al cambiar la cantidad, el stock se ajusta por la diferencia. Disponibles en el lote: <b>{{ $lote->disponibles() }}</b>.
    </p>
    <form method="POST" action="{{ route('lotes.retiros.update', [$lote, $retiro]) }}" data-form-principal>
        @csrf @method('PUT')
        <div class="fila">
            <div class="campo">
                <label for="cantidad">Cantidad (máx. {{ $retiro->cantidad + $lote->disponibles() }}) *</label>
                <input type="number" id="cantidad" name="cantidad" step="1" data-msg-max="No puedes retirar más de las unidades disponibles del lote." min="1" max="{{ $retiro->cantidad + $lote->disponibles() }}" value="{{ old('cantidad', $retiro->cantidad) }}" required>
            </div>
            <div class="campo">
                <label for="observacion">Observación</label>
                <input type="text" id="observacion" name="observacion" maxlength="200" value="{{ old('observacion', $retiro->observacion) }}">
            </div>
        </div>
        <div style="display:flex; gap:10px;">
            <button class="btn btn-primario" type="submit">Guardar cambios</button>
            <a class="btn btn-secundario" href="{{ route('lotes.show', $lote) }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
