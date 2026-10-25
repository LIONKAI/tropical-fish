@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head"><h2>Registrar lote de peces recibido</h2></div>
    <p class="texto-gris">Solo productos de la categoría <strong>Peces</strong>. La cantidad se suma al stock automáticamente.</p>

    <form method="post" action="{{ url('lotes/guardar') }}" class="mt">
        @csrf
        <div class="fila">
            <div>
                <label for="producto_id">Especie (producto) *</label>
                <select id="producto_id" name="producto_id" required>
                    <option value="">— Seleccione el pez —</option>
                </select>
            </div>
            <div>
                <label for="proveedor_id">Proveedor *</label>
                <select id="proveedor_id" name="proveedor_id" required>
                    <option value="">— Seleccione —</option>
                    @foreach ($proveedores as $pr)
                        <option value="{{ $pr->id }}">{{ $pr->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="fecha_recepcion">Fecha de recepción *</label>
                <input type="date" id="fecha_recepcion" name="fecha_recepcion" required value="{{ date('Y-m-d') }}">
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="cantidad_inicial">Cantidad inicial (unidades) *</label>
                <input type="number" id="cantidad_inicial" name="cantidad_inicial" min="1" required>
            </div>
            <div>
                <label for="precio_compra">Precio de compra por unidad (Bs)</label>
                <input type="number" id="precio_compra" name="precio_compra" min="0" step="0.01">
            </div>
        </div>

        <label>Condiciones del agua al llegar el lote</label>
        <div class="fila">
            <div>
                <label for="ph">pH (0–14)</label>
                <input type="number" id="ph" name="ph" min="0" max="14" step="0.01">
            </div>
            <div>
                <label for="temperatura">Temperatura (°C)</label>
                <input type="number" id="temperatura" name="temperatura" step="0.1">
            </div>
            <div>
                <label for="amoniaco">Amoníaco (mg/L)</label>
                <input type="number" id="amoniaco" name="amoniaco" min="0" step="0.001">
            </div>
            <div>
                <label for="nitritos">Nitritos (mg/L)</label>
                <input type="number" id="nitritos" name="nitritos" min="0" step="0.001">
            </div>
            <div>
                <label for="dureza">Dureza (°dGH)</label>
                <input type="number" id="dureza" name="dureza" min="0" step="0.1">
            </div>
        </div>
        <div>
            <label for="observaciones">Observaciones</label>
            <textarea id="observaciones" name="observaciones" placeholder="Estado de los peces al llegar, condiciones del transporte..."></textarea>
        </div>

        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Registrar lote</button>
            <a class="btn" href="{{ url('lotes') }}">Cancelar</a>
        </div>
    </form>
</div>

<script>
// Carga solo productos de categoría "por lotes" (peces)
document.addEventListener('DOMContentLoaded', async () => {
    const sel = document.getElementById('producto_id');
    const resp = await fetch('{{ url('api/productos/buscar') }}?tipo=peces&q=');
    const items = await resp.json();
    if (!items.length) {
        const op = document.createElement('option');
        op.textContent = '— Primero registre un producto en la categoría Peces —';
        sel.appendChild(op);
    }
    items.forEach(p => {
        const op = document.createElement('option');
        op.value = p.id;
        op.textContent = `${p.codigo} — ${p.nombre}`;
        sel.appendChild(op);
    });
});
</script>
@endsection
