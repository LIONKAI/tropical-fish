@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Sesiones registradas</h2>
        <a class="btn btn-sm" href="{{ url('usuarios') }}">← Usuarios</a>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Usuario</th><th>Nombre</th><th>IP</th><th>Inicio</th><th>Última actividad</th><th>Fin</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @forelse ($sesiones as $s)
            <tr class="{{ $s->activa ? '' : 'inactivo' }}">
                <td>{{ $s->usuario ?? '—' }}</td>
                <td>{{ $s->nombre_completo ?? '—' }}</td>
                <td>{{ $s->ip ?? '—' }}</td>
                <td>{{ $s->inicio ? date('d/m/Y H:i', strtotime($s->inicio)) : '—' }}</td>
                <td>{{ date('d/m/Y H:i', strtotime($s->ultima_actividad)) }}</td>
                <td>{{ $s->fin ? date('d/m/Y H:i', strtotime($s->fin)) : '—' }}</td>
                <td><span class="badge {{ $s->activa ? 'badge-ok' : 'badge-error' }}">{{ $s->activa ? 'Activa' : 'Cerrada' }}</span></td>
                <td class="num">
                    @if ($s->activa)
                    <form method="post" action="{{ url('usuarios/sesiones/cerrar') }}" style="display:inline"
                          data-confirmar="¿Cerrar esta sesión?">
                        @csrf
                        <input type="hidden" name="id_sesion" value="{{ $s->id_sesion }}">
                        <button class="btn btn-sm btn-peligro">Cerrar</button>
                    </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="vacio">No hay sesiones registradas.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
