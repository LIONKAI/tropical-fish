@extends('layouts.app')

@section('contenido')
<div class="card">
    <div class="card-head"><h2>Registrar venta</h2></div>

    <form method="post" action="{{ url('ventas/guardar') }}" data-confirmar="¿Confirmar la venta? Se descontará el stock.">
        @csrf
        <label>Productos vendidos *</label>
        <div data-lineas data-url-buscar="{{ url('api/productos/buscar') }}" data-modo="venta">
            <div class="lineas-lista"></div>
            <button type="button" class="btn btn-sm btn-agregar-linea">+ Agregar producto</button>
        </div>
        <div class="total-linea">Total: <span data-total>0.00</span> Bs</div>

        <div class="fila mt">
            <div>
                <label for="forma_pago">Forma de pago *</label>
                <select id="forma_pago" name="forma_pago" required>
                    <option value="">— Seleccione —</option>
                    <option value="efectivo">Efectivo</option>
                    <option value="qr">Código QR</option>
                </select>
            </div>
            <div>
                <label for="canal">Canal de venta *</label>
                <select id="canal" name="canal" required>
                    <option value="presencial">Presencial</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="facebook">Facebook</option>
                    <option value="tiktok">TikTok</option>
                    <option value="instagram">Instagram</option>
                    <option value="otro">Otro</option>
                </select>
            </div>
        </div>

        <div class="fila">
            <div>
                <label for="id_cliente">Cliente (opcional)</label>
                <select id="id_cliente" name="id_cliente">
                    <option value="0">— Cliente general —</option>
                </select>
            </div>
            <div>
                <label for="cliente_nuevo">o cliente nuevo</label>
                <input type="text" id="cliente_nuevo" name="cliente_nuevo" placeholder="Nombre del cliente">
            </div>
            <div>
                <label for="cliente_ci_nit">CI / NIT del cliente nuevo</label>
                <input type="text" id="cliente_ci_nit" name="cliente_ci_nit">
            </div>
            <div>
                <label for="cliente_telefono">Teléfono del cliente nuevo</label>
                <input type="text" id="cliente_telefono" name="cliente_telefono">
            </div>
        </div>
        <div class="fila">
            <div>
                <label for="observaciones">Observaciones</label>
                <input type="text" id="observaciones" name="observaciones">
            </div>
        </div>

        <div class="form-acciones">
            <button class="btn btn-primary" type="submit">Confirmar venta</button>
            <a class="btn" href="{{ url('ventas') }}">Cancelar</a>
        </div>
    </form>
</div>

<script>
// Carga clientes existentes en el selector
document.addEventListener('DOMContentLoaded', async () => {
    const sel = document.getElementById('id_cliente');
    const resp = await fetch('{{ url('api/clientes/buscar') }}?q=');
    const items = await resp.json();
    items.forEach(c => {
        const op = document.createElement('option');
        op.value = c.id_cliente;
        op.textContent = c.nombre + (c.ci_nit ? ' — ' + c.ci_nit : (c.telefono ? ' — ' + c.telefono : ''));
        sel.appendChild(op);
    });
});
</script>
@endsection
