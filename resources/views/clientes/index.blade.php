@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head"><h2>Clientes</h2></div>

    <form class="toolbar" method="post" action="{{ url('clientes/guardar') }}">
        @csrf
        <div class="campo">
            <label for="nombre">Nombre del cliente *</label>
            <input type="text" id="nombre" name="nombre" required>
        </div>
        <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="text" id="telefono" name="telefono">
        </div>
        <button class="btn btn-primary" type="submit">Registrar cliente</button>
    </form>

    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Nombre</th><th>Teléfono</th><th class="num">Ventas registradas</th><th>Desde</th></tr></thead>
        <tbody>
        @forelse ($clientes as $c)
            <tr>
                <td>{{ $c->nombre }}</td>
                <td>{{ $c->telefono ?? '—' }}</td>
                <td class="num">{{ $c->num_ventas }}</td>
                <td>{{ date('d/m/Y', strtotime($c->creado_en)) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="vacio">No hay clientes registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
