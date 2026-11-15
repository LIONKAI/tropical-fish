@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head"><h2>Registrar lote de peces recibido</h2></div>
    <p class="texto-gris">Solo productos de la categoría <strong>Peces</strong>. La cantidad se suma al stock automáticamente y el código se genera solo (L-AÑO-###).</p>

    <form method="post" action="{{ url('lotes/guardar') }}" class="mt">
        @csrf
        <div class="fila">
            <div>
                <label for="id_producto">Especie (producto) *</label>
                <select id="id_producto" name="id_producto" required>
                    <option value="">— Seleccione el pez —</option>
                </select>
            </div>
            <div>
                <label for="id_proveedor">Proveedor *</label>
                <select id="id_proveedor" name="id_proveedor" required>
                    <option value="">— Seleccione —</option>
                    @foreach ($proveedores as $pr)
                        <option value="{{ $pr->id_proveedor }}">{{ $pr->nombre }}</option>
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
                <label for="ph_agua">pH (0–14)</label>
                <input type="number" id="ph_agua" name="ph_agua" min="0" max="14" step="0.01">
            </div>
            <div>
                <label for="temperatura_c">Temperatura (°C)</label>
                <input type="number" id="temperatura_c" name="temperatura_c" step="0.1">
            </div>
            <div>
                <label for="amoniaco_ppm">Amoníaco (ppm)</label>
                <input type="number" id="amoniaco_ppm" name="amoniaco_ppm" min="0" step="0.001">
            </div>
            <div>
                <label for="nitritos_ppm">Nitritos (ppm)</label>
                <input type="number" id="nitritos_ppm" name="nitritos_ppm" min="0" step="0.001">
            </div>
            <div>
                <label for="dureza_gh">Dureza (°dGH)</label>
                <input type="number" id="dureza_gh" name="dureza_gh" min="0" step="0.1">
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
    const sel = document.getElementById('id_producto');
    const resp = await fetch('{{ url('api/productos/buscar') }}?tipo=peces&q=');
    const items = await resp.json();
    if (!items.length) {
        const op = document.createElement('option');
        op.textContent = '— Primero registre un producto en la categoría Peces —';
        sel.appendChild(op);
    }
    items.forEach(p => {
        const op = document.createElement('option');
        op.value = p.id_producto;
        op.textContent = `${p.codigo} — ${p.nombre}`;
        sel.appendChild(op);
    });
});
</script>
@endsection
