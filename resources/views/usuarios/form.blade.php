@extends('layouts.app')

@section('contenido')
@php $editar = $u !== null; @endphp
<div class="card">
    <div class="card-head"><h2>{{ $editar ? 'Editar usuario' : 'Registrar usuario' }}</h2></div>
    <form method="post" action="{{ url($editar ? "usuarios/actualizar/{$u->id_usuario}" : 'usuarios/guardar') }}">
        @csrf
        <div class="fila">
            <div>
                <label for="ci">CI *</label>
                <input type="text" id="ci" name="ci" required
                       value="{{ $u->ci ?? '' }}" placeholder="Cédula de identidad">
            </div>
            <div>
                <label for="nombre_completo">Nombre completo *</label>
                <input type="text" id="nombre_completo" name="nombre_completo" required
                       value="{{ $u->nombre_completo ?? '' }}">
            </div>
            <div>
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono"
                       value="{{ $u->telefono ?? '' }}">
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="usuario">Nombre de usuario *</label>
                <input type="text" id="usuario" name="usuario" required
                       value="{{ $u->usuario ?? '' }}">
            </div>
            <div>
                <label for="rol">Rol *</label>
                <select id="rol" name="rol">
                    <option value="vendedor"      {{ ($u->rol ?? '') === 'vendedor' ? 'selected' : '' }}>Vendedor</option>
                    <option value="administrador" {{ ($u->rol ?? '') === 'administrador' ? 'selected' : '' }}>Administrador</option>
                </select>
            </div>
            <div>
                <label for="clave">Contraseña {{ $editar ? '(dejar vacío para no cambiar)' : '*' }}</label>
                <input type="password" id="clave" name="clave" {{ $editar ? '' : 'required' }} minlength="4">
            </div>
        </div>
        @if ($editar)
            <p class="texto-gris">Código: <strong>{{ $u->codigo }}</strong></p>
        @endif
        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Guardar</button>
            <a class="btn" href="{{ url('usuarios') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
