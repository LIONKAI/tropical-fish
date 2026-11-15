@extends('layouts.app')

@section('contenido')
@php $editar = $p !== null; @endphp
<div class="card">
    <div class="card-head"><h2>{{ $editar ? 'Editar producto' : 'Registrar producto' }}</h2></div>
    <form method="post" action="{{ url($editar ? "productos/actualizar/{$p->id_producto}" : 'productos/guardar') }}">
        @csrf
        <div class="fila">
            <div>
                <label for="codigo">Código (vacío = automático PRD-#####)</label>
                <input type="text" id="codigo" name="codigo"
                       value="{{ $p->codigo ?? '' }}" placeholder="Se genera solo si lo deja vacío">
            </div>
            <div>
                <label for="nombre">Nombre *</label>
                <input type="text" id="nombre" name="nombre" required
                       value="{{ $p->nombre ?? '' }}">
            </div>
            <div>
                <label for="id_categoria">Categoría *</label>
                <select id="id_categoria" name="id_categoria" required>
                    <option value="">— Seleccione —</option>
                    @foreach ($categorias as $c)
                        <option value="{{ $c->id_categoria }}" {{ ($p->id_categoria ?? '') == $c->id_categoria ? 'selected' : '' }}>
                            {{ $c->nombre }}{{ $c->maneja_lotes ? ' (por lotes)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="id_proveedor">Proveedor</label>
                <select id="id_proveedor" name="id_proveedor">
                    <option value="">— Sin asignar —</option>
                    @foreach ($proveedores as $pr)
                        <option value="{{ $pr->id_proveedor }}" {{ ($p->id_proveedor ?? '') == $pr->id_proveedor ? 'selected' : '' }}>
                            {{ $pr->nombre }} ({{ ucfirst($pr->tipo) }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="unidad">Unidad de medida</label>
                <input type="text" id="unidad" name="unidad"
                       value="{{ $p->unidad ?? 'unidad' }}" placeholder="unidad, frasco, bolsa, par...">
            </div>
            <div>
                <label for="precio_compra">Precio de compra (Bs)</label>
                <input type="number" id="precio_compra" name="precio_compra" min="0" step="0.01"
                       value="{{ $p->precio_compra ?? '0' }}">
            </div>
            <div>
                <label for="precio_venta">Precio de venta (Bs)</label>
                <input type="number" id="precio_venta" name="precio_venta" min="0" step="0.01"
                       value="{{ $p->precio_venta ?? '0' }}">
            </div>
            <div>
                <label for="stock_minimo">Stock mínimo</label>
                <input type="number" id="stock_minimo" name="stock_minimo" min="0"
                       value="{{ $p->stock_minimo ?? '0' }}">
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="descripcion">Descripción</label>
                <input type="text" id="descripcion" name="descripcion"
                       value="{{ $p->descripcion ?? '' }}">
            </div>
        </div>

        <div class="check-linea">
            <input type="checkbox" id="control_especial" name="control_especial" value="1"
                   {{ !empty($p->control_especial) ? 'checked' : '' }}>
            <label for="control_especial">Producto con control especial (reactivos, medidores u otros regulados por normativa)</label>
        </div>
        <div class="fila mt">
            <div>
                <label for="nota_control">Nota de control</label>
                <input type="text" id="nota_control" name="nota_control"
                       value="{{ $p->nota_control ?? '' }}" placeholder="Ej. Registro SENASAG Nro. ...">
            </div>
            <div>
                <label for="fecha_vencimiento">Fecha de vencimiento</label>
                <input type="date" id="fecha_vencimiento" name="fecha_vencimiento"
                       value="{{ isset($p->fecha_vencimiento) && $p->fecha_vencimiento ? \Carbon\Carbon::parse($p->fecha_vencimiento)->format('Y-m-d') : '' }}">
            </div>
        </div>

        @if ($editar)
            <p class="texto-gris mt">Stock actual: <strong>{{ $p->stock_actual }}</strong> {{ $p->unidad }}.
                El stock solo cambia mediante entradas de mercadería, lotes, ventas o retiros.</p>
        @endif

        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Guardar</button>
            <a class="btn" href="{{ url('productos') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
