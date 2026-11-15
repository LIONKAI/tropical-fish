@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head"><h2>Registrar entrada de mercadería</h2></div>
    <p class="texto-gris">Solo para productos que <strong>no</strong> son peces. Los peces se reciben como
        <a href="{{ url('lotes/crear') }}">lote</a> con sus condiciones del agua.</p>

    <form method="post" action="{{ url('entradas/guardar') }}" class="mt">
        @csrf
        <div class="fila">
            <div>
                <label for="id_proveedor">Proveedor *</label>
                <select id="id_proveedor" name="id_proveedor" required>
                    <option value="">— Seleccione —</option>
                    @foreach ($proveedores as $pr)
                        <option value="{{ $pr->id_proveedor }}">{{ $pr->nombre }} ({{ ucfirst($pr->tipo) }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="nro_documento">Nro. de documento / factura de compra</label>
                <input type="text" id="nro_documento" name="nro_documento">
            </div>
            <div>
                <label for="observaciones">Observaciones</label>
                <input type="text" id="observaciones" name="observaciones">
            </div>
        </div>

        <label>Productos de la entrada *</label>
        <div data-lineas data-url-buscar="{{ url('api/productos/buscar') }}?tipo=no-peces" data-modo="entrada">
            <div class="lineas-lista"></div>
            <button type="button" class="btn btn-sm btn-agregar-linea">+ Agregar producto</button>
        </div>
        <div class="total-linea">Total: <span data-total>0.00</span> Bs</div>

        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Confirmar entrada</button>
            <a class="btn" href="{{ url('entradas') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
