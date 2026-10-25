@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head">
        <h2>{{ $pr->nombre }}</h2>
        <a class="btn btn-sm" href="{{ url('proveedores') }}">← Proveedores</a>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>Teléfono</small><strong>{{ $pr->telefono ?? '—' }}</strong></div>
        <div class="dato"><small>Tipo</small><strong>{{ ucfirst($pr->tipo) }}</strong></div>
        <div class="dato"><small>Correo</small><strong>{{ $pr->correo ?? '—' }}</strong></div>
        <div class="dato"><small>Dirección</small><strong>{{ $pr->direccion ?? '—' }}</strong></div>
        <div class="dato"><small>Estado</small>
            <strong><span class="badge {{ $pr->activo ? 'badge-ok' : 'badge-error' }}">{{ $pr->activo ? 'Activo' : 'Inactivo' }}</span></strong>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Productos de este proveedor</h2></div>
        <div class="tabla-responsive">
        <table>
            <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th class="num">Stock</th></tr></thead>
            <tbody>
            @forelse ($productos as $p)
                <tr>
                    <td>{{ $p->codigo }}</td>
                    <td>{{ $p->nombre }}</td>
                    <td>{{ $p->categoria }}</td>
                    <td class="num">{{ $p->stock }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="vacio">Sin productos asociados.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2>Lotes recibidos</h2></div>
        <div class="tabla-responsive">
        <table>
            <thead><tr><th>Lote</th><th>Producto</th><th>Fecha</th><th class="num">Inicial</th><th class="num">Retirados</th></tr></thead>
            <tbody>
            @forelse ($lotes as $l)
                <tr>
                    <td>{{ $l->codigo_lote }}</td>
                    <td>{{ $l->producto }}</td>
                    <td>{{ date('d/m/Y', strtotime($l->fecha_recepcion)) }}</td>
                    <td class="num">{{ $l->cantidad_inicial }}</td>
                    <td class="num">{{ $l->total_retirado }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="vacio">Sin lotes registrados.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>
@endsection
