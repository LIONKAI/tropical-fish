@extends('layouts.app')

@section('contenido')
@php $esAdmin = auth()->user()->esAdmin(); @endphp
<div class="card">
    <div class="card-head">
        <h2>Productos</h2>
        @if ($esAdmin)
        <div>
            <a class="btn btn-sm" href="{{ url('importar') }}">Importar CSV</a>
            <a class="btn btn-primary btn-sm" href="{{ url('productos/crear') }}">+ Nuevo producto</a>
        </div>
        @endif
    </div>

    <form class="toolbar" method="get" action="{{ url('productos') }}">
        <div class="campo">
            <label for="q">Buscar</label>
            <input type="text" id="q" name="q" value="{{ $filtros['q'] }}" placeholder="Nombre o código...">
        </div>
        <div class="campo">
            <label for="categoria">Categoría</label>
            <select id="categoria" name="categoria">
                <option value="0">Todas</option>
                @foreach ($categorias as $c)
                    <option value="{{ $c->id_categoria }}" {{ $filtros['categoria'] == $c->id_categoria ? 'selected' : '' }}>{{ $c->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="proveedor">Proveedor</label>
            <select id="proveedor" name="proveedor">
                <option value="0">Todos</option>
                @foreach ($proveedores as $pr)
                    <option value="{{ $pr->id_proveedor }}" {{ $filtros['proveedor'] == $pr->id_proveedor ? 'selected' : '' }}>{{ $pr->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="check-linea">
            <input type="checkbox" id="critico" name="critico" value="1" {{ $filtros['critico'] ? 'checked' : '' }}>
            <label for="critico">Solo stock crítico</label>
        </div>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn btn-sm" href="{{ url('productos') }}">Limpiar</a>
    </form>

    <div class="tabla-responsive">
    <table>
        <thead>
            <tr>
                <th>Código</th><th>Producto</th><th>Categoría</th><th>Proveedor</th>
                <th class="num">P. venta (Bs)</th><th class="num">Stock</th><th class="num">Mín.</th>
                <th>Estado</th>@if ($esAdmin)<th></th>@endif
            </tr>
        </thead>
        <tbody>
        @forelse ($productos as $p)
            <tr class="{{ $p->activo ? '' : 'inactivo' }} {{ $p->stock_actual <= $p->stock_minimo ? 'fila-alerta' : '' }}">
                <td>{{ $p->codigo }}</td>
                <td>
                    {{ $p->nombre }}
                    @if ($p->maneja_lotes)<span class="badge badge-info">por lotes</span>@endif
                    @if ($p->control_especial)<span class="badge badge-aviso" title="{{ $p->nota_control ?? '' }}">SENASAG</span>@endif
                </td>
                <td>{{ $p->categoria }}</td>
                <td>{{ $p->proveedor ?? '—' }}</td>
                <td class="num">{{ number_format($p->precio_venta, 2) }}</td>
                <td class="num">
                    @if ($p->stock_actual <= $p->stock_minimo)
                        <span class="badge badge-error">{{ $p->stock_actual }}</span>
                    @else
                        <strong>{{ $p->stock_actual }}</strong>
                    @endif
                    <small class="texto-gris">{{ $p->unidad }}</small>
                </td>
                <td class="num">{{ $p->stock_minimo }}</td>
                <td><span class="badge {{ $p->activo ? 'badge-ok' : 'badge-error' }}">{{ $p->activo ? 'Activo' : 'Inactivo' }}</span></td>
                @if ($esAdmin)
                <td class="num">
                    <a class="btn btn-sm" href="{{ url("productos/editar/{$p->id_producto}") }}">Editar</a>
                    <form method="post" action="{{ url("productos/estado/{$p->id_producto}") }}" style="display:inline"
                          data-confirmar="¿Cambiar el estado de este producto?">
                        @csrf
                        <button class="btn btn-sm">{{ $p->activo ? 'Desactivar' : 'Activar' }}</button>
                    </form>
                    <form method="post" action="{{ url("productos/eliminar/{$p->id_producto}") }}" style="display:inline"
                          data-confirmar="¿Eliminar definitivamente este producto? Solo es posible si no tiene movimientos.">
                        @csrf
                        <button class="btn btn-sm btn-peligro">Eliminar</button>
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
        <thead><tr><th>Código</th><th>Nombre</th><th>Manejo por lotes</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @foreach ($categorias as $c)
            <tr>
                <td>{{ $c->codigo }}</td>
                <td>{{ $c->nombre }}</td>
                <td>@if ($c->maneja_lotes)<span class="badge badge-info">Sí (peces)</span>@else No @endif</td>
                <td><span class="badge {{ $c->activo ? 'badge-ok' : 'badge-error' }}">{{ $c->activo ? 'Activa' : 'Inactiva' }}</span></td>
                <td class="num">
                    <form method="post" action="{{ url("categorias/estado/{$c->id_categoria}") }}" style="display:inline">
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
