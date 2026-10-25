@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>Sesiones activas registradas</h2>
        <a class="btn btn-sm" href="{{ url('usuarios') }}">← Usuarios</a>
    </div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Usuario</th><th>Nombre</th><th>IP</th><th>Inicio</th><th>Última actividad</th></tr></thead>
        <tbody>
        @forelse ($sesiones as $s)
            <tr>
                <td>{{ $s->usuario }}</td>
                <td>{{ $s->nombre }}</td>
                <td>{{ $s->ip ?? '—' }}</td>
                <td>{{ date('d/m/Y H:i', strtotime($s->creado_en)) }}</td>
                <td>{{ date('d/m/Y H:i', strtotime($s->ultima_actividad)) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="vacio">No hay sesiones registradas.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
