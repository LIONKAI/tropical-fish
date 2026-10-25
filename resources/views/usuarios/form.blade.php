@extends('layouts.app')

@section('contenido')
@php $editar = $u !== null; @endphp
<div class="card">
    <div class="card-head"><h2>{{ $editar ? 'Editar usuario' : 'Registrar usuario' }}</h2></div>
    <form method="post" action="{{ url($editar ? "usuarios/actualizar/{$u->id}" : 'usuarios/guardar') }}">
        @csrf
        <div class="fila">
            <div>
                <label for="nombre">Nombre completo *</label>
                <input type="text" id="nombre" name="nombre" required
                       value="{{ $u->nombre ?? '' }}">
            </div>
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
                <input type="password" id="clave" name="clave" {{ $editar ? '' : 'required' }} minlength="6">
            </div>
        </div>
        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Guardar</button>
            <a class="btn" href="{{ url('usuarios') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
