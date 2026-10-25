@extends('layouts.app')

@section('contenido')
@php $esAdmin = auth()->user()->esAdmin(); @endphp
<div class="card">
    <div class="card-head">
        <h2>Productos</h2>
        @if ($esAdmin)
        <div>
            <a class="btn btn-sm" href="{{ url('productos/importar') }}">Importar CSV</a>
            <a class="btn btn-primary btn-sm" href="{{ url('productos/crear') }}">+ Nuevo producto</a>
        </div>
        @endif
    </div>

    <form class="toolbar" method="get" action="{{ url('productos') }}">
        <div class="campo">
            <label for="q">Buscar por nombre o código</label>
            <input type="text" id="q" name="q" value="{{ $busqueda }}" placeholder="Ej. guppy, A-001...">
        </div>
        <button class="btn" type="submit">Buscar</button>
        @if ($busqueda !== '')
            <a class="btn btn-sm" href="{{ url('productos') }}">Limpiar</a>
        @endif
    </form>

    <div class="tabla-responsive">
    <table>
        <thead>
            <tr>
                <th>Código</th><th>Producto</th><th>Categoría</th><th>Proveedor</th>
                <th class="num">P. venta (Bs)</th><th class="num">Stock</th><th class="num">Mín.</th>
                <th>Control</th>@if ($esAdmin)<th></th>@endif
            </tr>
        </thead>
        <tbody>
        @forelse ($productos as $p)
            <tr class="{{ $p->activo ? '' : 'inactivo' }} {{ $p->stock <= $p->stock_minimo ? 'fila-alerta' : '' }}">
                <td>{{ $p->codigo }}</td>
                <td>
                    {{ $p->nombre }}
                    @if ($p->maneja_lotes)<span class="badge badge-info">por lotes</span>@endif
                </td>
                <td>{{ $p->categoria }}</td>
                <td>{{ $p->proveedor ?? '—' }}</td>
                <td class="num">{{ number_format($p->precio_venta, 2) }}</td>
                <td class="num">
                    @if ($p->stock <= $p->stock_minimo)
                        <span class="badge badge-error">{{ $p->stock }}</span>
                    @else
                        <strong>{{ $p->stock }}</strong>
                    @endif
                    <small class="texto-gris">{{ $p->unidad }}</small>
                </td>
                <td class="num">{{ $p->stock_minimo }}</td>
                <td>
                    @if ($p->control_especial)
                        <span class="badge badge-aviso" title="{{ $p->nota_control ?? '' }}">SENASAG</span>
                    @else — @endif
                </td>
                @if ($esAdmin)
                <td class="num">
                    <a class="btn btn-sm" href="{{ url("productos/editar/{$p->id}") }}">Editar</a>
                    <form method="post" action="{{ url("productos/estado/{$p->id}") }}" style="display:inline"
                          data-confirmar="¿Cambiar el estado de este producto?">
                        @csrf
                        <button class="btn btn-sm btn-peligro">{{ $p->activo ? 'Desactivar' : 'Activar' }}</button>
                    </form>
                </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="9" class="vacio">No se encontraron productos.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>

@if ($esAdmin)
<div class="card">
    <div class="card-head"><h2>Categorías</h2></div>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Nombre</th><th>Manejo por lotes</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @foreach ($categorias as $c)
            <tr>
                <td>{{ $c->nombre }}</td>
                <td>@if ($c->maneja_lotes)<span class="badge badge-info">Sí (peces)</span>@else No @endif</td>
                <td><span class="badge {{ $c->activo ? 'badge-ok' : 'badge-error' }}">{{ $c->activo ? 'Activa' : 'Inactiva' }}</span></td>
                <td class="num">
                    <form method="post" action="{{ url("categorias/estado/{$c->id}") }}" style="display:inline">
                        @csrf
                        <input type="hidden" name="activo" value="{{ $c->activo ? '0' : '1' }}">
                        <button class="btn btn-sm">{{ $c->activo ? 'Desactivar' : 'Activar' }}</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    <form class="toolbar mt" method="post" action="{{ url('categorias/guardar') }}">
        @csrf
        <div class="campo">
            <label for="ncat">Nueva categoría</label>
            <input type="text" id="ncat" name="nombre" required placeholder="Nombre de la categoría">
        </div>
        <div class="check-linea">
            <input type="checkbox" id="mlotes" name="maneja_lotes" value="1">
            <label for="mlotes">Se maneja por lotes (peces)</label>
        </div>
        <button class="btn" type="submit">Agregar categoría</button>
    </form>
</div>
@endif
@endsection
