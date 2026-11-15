@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head"><h2>Editar lote {{ $l->codigo_lote }}</h2>
        <a class="btn btn-sm" href="{{ url("lotes/ver/{$l->id_lote}") }}">← Volver al lote</a>
    </div>
    <p class="texto-gris">Especie: <strong>{{ $l->producto }}</strong> (no se puede cambiar).
        Si corrige la cantidad inicial, el stock se ajusta por diferencia (retirados: {{ $l->cantidad_retirada }}).</p>

    <form method="post" action="{{ url("lotes/actualizar/{$l->id_lote}") }}" class="mt">
        @csrf
        <input type="hidden" name="id_producto" value="{{ $l->id_producto }}">
        <div class="fila">
            <div>
                <label for="id_proveedor">Proveedor *</label>
                <select id="id_proveedor" name="id_proveedor" required>
                    @foreach ($proveedores as $pr)
                        <option value="{{ $pr->id_proveedor }}" {{ $l->id_proveedor == $pr->id_proveedor ? 'selected' : '' }}>{{ $pr->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="fecha_recepcion">Fecha de recepción *</label>
                <input type="date" id="fecha_recepcion" name="fecha_recepcion" required
                       value="{{ \Carbon\Carbon::parse($l->fecha_recepcion)->format('Y-m-d') }}">
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="cantidad_inicial">Cantidad inicial * (mín. {{ $l->cantidad_retirada }})</label>
                <input type="number" id="cantidad_inicial" name="cantidad_inicial"
                       min="{{ max(1, $l->cantidad_retirada) }}" value="{{ $l->cantidad_inicial }}" required>
            </div>
            <div>
                <label for="precio_compra">Precio de compra por unidad (Bs)</label>
                <input type="number" id="precio_compra" name="precio_compra" min="0" step="0.01" value="{{ $l->precio_compra }}">
            </div>
        </div>

        <label>Condiciones del agua</label>
        <div class="fila">
            <div>
                <label for="ph_agua">pH (0–14)</label>
                <input type="number" id="ph_agua" name="ph_agua" min="0" max="14" step="0.01" value="{{ $l->ph_agua }}">
            </div>
            <div>
                <label for="temperatura_c">Temperatura (°C)</label>
                <input type="number" id="temperatura_c" name="temperatura_c" step="0.1" value="{{ $l->temperatura_c }}">
            </div>
            <div>
                <label for="amoniaco_ppm">Amoníaco (ppm)</label>
                <input type="number" id="amoniaco_ppm" name="amoniaco_ppm" min="0" step="0.001" value="{{ $l->amoniaco_ppm }}">
            </div>
            <div>
                <label for="nitritos_ppm">Nitritos (ppm)</label>
                <input type="number" id="nitritos_ppm" name="nitritos_ppm" min="0" step="0.001" value="{{ $l->nitritos_ppm }}">
            </div>
            <div>
                <label for="dureza_gh">Dureza (°dGH)</label>
                <input type="number" id="dureza_gh" name="dureza_gh" min="0" step="0.1" value="{{ $l->dureza_gh }}">
            </div>
        </div>
        <div>
            <label for="observaciones">Observaciones</label>
            <textarea id="observaciones" name="observaciones">{{ $l->observaciones }}</textarea>
        </div>

        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Guardar cambios</button>
            <a class="btn" href="{{ url("lotes/ver/{$l->id_lote}") }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
