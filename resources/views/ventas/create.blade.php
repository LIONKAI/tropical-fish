@extends('layouts.app')

@php $editando = isset($venta); @endphp
@section('titulo', $editando ? 'Editar venta' : 'Nueva venta')
@section('miga')<a href="{{ route('inicio') }}">Inicio</a> / <a href="{{ route('ventas.index') }}">Ventas</a> / @if($editando)<a href="{{ route('ventas.show', $venta) }}">{{ $venta->codigo }}</a> / <b>Editar</b>@else<b>Nueva venta</b>@endif @endsection
@section('contenido')
<div class="encabezado-pagina"><h1>{{ $editando ? 'Editar venta '.$venta->codigo : 'Nueva venta' }}</h1></div>

<form method="POST" action="{{ $editando ? route('ventas.update', $venta) : route('ventas.store') }}" id="form-venta" data-form-principal>
    @csrf
    @if($editando) @method('PUT') @endif
    <div class="grid-2" style="grid-template-columns: 3fr 2fr;">
        <div class="tarjeta">
            <h2><x-icono n="carrito" tam="18" /> Productos</h2>
            <div style="display:flex; gap:8px; margin-bottom:14px;">
                <select id="sel-producto" style="flex:1; padding:9px 12px; border:1px solid var(--borde); border-radius:7px;">
                    <option value="">Buscar producto por código o nombre…</option>
                    @foreach($productos as $p)
                    <option value="{{ $p->id }}" data-codigo="{{ $p->codigo }}" data-nombre="{{ $p->nombre }}" data-precio="{{ $p->precio_venta }}" data-stock="{{ $p->stock_actual }}" @disabled($p->stock_actual < 1)>
                        {{ $p->codigo }} — {{ $p->nombre }} (disp: {{ $p->stock_actual }})
                    </option>
                    @endforeach
                </select>
                <input type="number" id="sel-cantidad" min="1" value="1" style="width:70px; padding:9px; border:1px solid var(--borde); border-radius:7px;">
                <button type="button" class="btn btn-secundario" id="btn-agregar"><x-icono n="mas" tam="15" /> Agregar</button>
            </div>
            <small class="msg-campo" id="msg-agregar" hidden style="margin:-8px 0 12px;"></small>

            <table class="tabla">
                <thead><tr><th>Producto</th><th>Disp.</th><th>Cant.</th><th>P. unit.</th><th>Subtotal</th><th></th></tr></thead>
                <tbody id="carrito"></tbody>
            </table>
            <p class="nota-info"><x-icono n="info" tam="14" /> El detalle se genera automáticamente y el stock se descuenta al confirmar. No se permite vender más de lo disponible.</p>
            <div id="inputs-venta"></div>
        </div>

        <div>
            <div class="tarjeta">
                <div class="campo">
                    <label for="cliente_id" style="display:flex;align-items:center;gap:6px;"><x-icono n="usuario" /> Cliente (opcional)</label>
                    <div style="display:flex; gap:8px;">
                    <select id="cliente_id" name="cliente_id" style="flex:1; padding:9px 12px; border:1px solid var(--borde); border-radius:7px;">
                        <option value="">Cliente general</option>
                        @foreach($clientes as $c)
                        <option value="{{ $c->id }}" @selected(old('cliente_id', $editando ? $venta->cliente_id : null) == $c->id)>{{ $c->nombre }}{{ $c->ci ? ' (CI '.$c->ci.')' : '' }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-secundario btn-icono" id="btn-cliente-nuevo" title="Registrar cliente nuevo" aria-label="Registrar cliente nuevo" style="height:38px; width:40px;"><x-icono n="usuario-mas" /></button>
                    </div>
                </div>
                <div class="campo" id="campo-cliente-nuevo" style="{{ old('cliente_nuevo') ? '' : 'display:none;' }}">
                    <input type="text" name="cliente_nuevo" value="{{ old('cliente_nuevo') }}" placeholder="…o escribe un nombre para registrar cliente nuevo" style="width:100%; padding:9px 12px; border:1px solid var(--borde); border-radius:7px;"
                           maxlength="150" autocomplete="off" data-patron="^[\p{L}\p{N}][\p{L}\p{N} .,'&amp;()/#°+\-]*$" data-msg-patron="El nombre contiene caracteres no permitidos.">
                </div>
                <div class="campo">
                    <label style="display:flex;align-items:center;gap:6px;"><x-icono n="efectivo" /> Forma de pago *</label>
                    <div class="segmentado ancho">
                        <label><input type="radio" name="forma_pago" value="efectivo" @checked(old('forma_pago', $editando ? $venta->forma_pago : 'efectivo') === 'efectivo')><x-icono n="efectivo" tam="15" /> Efectivo</label>
                        <label><input type="radio" name="forma_pago" value="qr" @checked(old('forma_pago', $editando ? $venta->forma_pago : null) === 'qr')><x-icono n="qr" tam="15" /> QR</label>
                    </div>
                </div>
                <div class="campo">
                    <label for="canal" style="display:flex;align-items:center;gap:6px;"><x-icono n="compartir" /> Canal de venta *</label>
                    <select id="canal" name="canal" required style="width:100%; padding:9px 12px; border:1px solid var(--borde); border-radius:7px;">
                        @foreach(['presencial' => 'Presencial', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'instagram' => 'Instagram', 'otro' => 'Otro'] as $v => $txt)
                        <option value="{{ $v }}" @selected(old('canal', $editando ? $venta->canal : 'presencial') === $v)>{{ $txt }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="border-top:1px solid var(--borde); padding-top:12px; margin-top:6px;">
                    <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--texto-suave);"><span>Unidades</span><b id="venta-unidades">0</b></div>
                    <div class="total-venta" style="display:flex;justify-content:space-between;align-items:baseline;"><span style="font-weight:700;">TOTAL</span><span id="venta-total" style="font-size:26px;font-weight:700;color:var(--primario-osc);">Bs 0,00</span></div>
                </div>
                <button class="btn btn-primario" type="submit" style="width:100%; justify-content:center; margin-top:14px;"><x-icono n="check" tam="15" /> {{ $editando ? 'Guardar cambios' : 'Confirmar venta' }}</button>
                <a class="btn btn-secundario" href="{{ $editando ? route('ventas.show', $venta) : route('ventas.index') }}" style="width:100%; justify-content:center; margin-top:8px;">Cancelar</a>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
const selProd = document.getElementById('sel-producto');
const selCant = document.getElementById('sel-cantidad');
const carrito = document.getElementById('carrito');
const inputs = document.getElementById('inputs-venta');
let items = @json($itemsIniciales ?? []);
const msgAgregar = document.getElementById('msg-agregar');
const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let erroresServidor = window.TF_ERRORES || {};

function avisar(texto) {
    msgAgregar.textContent = texto || '';
    msgAgregar.hidden = !texto;
}

// Si el servidor devolvió errores, se reconstruye el carrito con lo que se había elegido
(() => {
    const previos = window.TF_OLD && window.TF_OLD.items;
    if (!previos) return;
    const lista = Array.isArray(previos) ? previos : Object.values(previos);
    const reconstruidos = lista.map(o => {
        const opt = selProd.querySelector(`option[value="${o.producto_id}"]`);
        if (!opt) return null;
        return { id: String(o.producto_id), codigo: opt.dataset.codigo, nombre: opt.dataset.nombre,
                 precio: parseFloat(opt.dataset.precio), stock: parseInt(opt.dataset.stock), cantidad: parseInt(o.cantidad) || 1 };
    }).filter(Boolean);
    if (reconstruidos.length) items = reconstruidos;
})();

function render() {
    carrito.innerHTML = '';
    inputs.innerHTML = '';
    let total = 0, unidades = 0;
    items.forEach((it, i) => {
        const sub = it.cantidad * it.precio;
        total += sub; unidades += it.cantidad;
        carrito.insertAdjacentHTML('beforeend', `<tr>
            <td>${esc(it.codigo)} ${esc(it.nombre)}</td><td>${it.stock}</td>
            <td><input type="number" class="cant-edit${erroresServidor[`items.${i}.cantidad`] ? ' invalido' : ''}" data-i="${i}" min="1" max="${it.stock}" value="${it.cantidad}" style="width:64px; padding:5px; border:1px solid var(--borde); border-radius:6px;" aria-label="Cantidad">
                ${erroresServidor[`items.${i}.cantidad`] ? `<small class="msg-campo">${esc(erroresServidor[`items.${i}.cantidad`][0])}</small>` : ''}</td>
            <td>Bs ${it.precio.toFixed(2).replace(".", ",")}</td><td>Bs ${sub.toFixed(2).replace(".", ",")}</td>
            <td><button type="button" class="btn btn-sm btn-peligro btn-icono quitar" data-i="${i}" title="Quitar" aria-label="Quitar"><x-icono n="eliminar" /></button></td>
        </tr>`);
        inputs.insertAdjacentHTML('beforeend',
            `<input type="hidden" name="items[${i}][producto_id]" value="${it.id}">
             <input type="hidden" name="items[${i}][cantidad]" value="${it.cantidad}" class="input-cant" data-i="${i}">`);
    });
    document.getElementById('venta-total').textContent = 'Bs ' + total.toFixed(2).replace('.', ',');
    document.getElementById('venta-unidades').textContent = unidades;
}

document.getElementById('btn-agregar').addEventListener('click', () => {
    const opt = selProd.options[selProd.selectedIndex];
    if (!opt || !opt.value) { avisar('Elige un producto de la lista.'); selProd.focus(); return; }
    const cant = parseInt(selCant.value);
    if (!cant || cant < 1) { avisar('La cantidad debe ser al menos 1.'); selCant.focus(); return; }
    const stock = parseInt(opt.dataset.stock);
    const existente = items.find(i => i.id === opt.value);
    const enCarrito = existente ? existente.cantidad : 0;
    if (enCarrito + cant > stock) {
        avisar(`Solo hay ${stock} unidad(es) disponible(s) de ${opt.dataset.nombre}` + (enCarrito ? ` (ya tienes ${enCarrito} en la venta).` : '.'));
        selCant.focus(); return;
    }
    avisar('');
    erroresServidor = {};
    if (existente) { existente.cantidad += cant; }
    else { items.push({ id: opt.value, codigo: opt.dataset.codigo, nombre: opt.dataset.nombre, precio: parseFloat(opt.dataset.precio), stock, cantidad: cant }); }
    selProd.selectedIndex = 0; selCant.value = 1;
    render();
});

carrito.addEventListener('click', e => {
    const b = e.target.closest('.quitar');
    if (b) { items.splice(parseInt(b.dataset.i), 1); erroresServidor = {}; render(); }
});
carrito.addEventListener('change', e => {
    if (e.target.classList.contains('cant-edit')) {
        const i = parseInt(e.target.dataset.i);
        const pedida = parseInt(e.target.value) || 1;
        items[i].cantidad = Math.min(Math.max(1, pedida), items[i].stock);
        erroresServidor = {};
        render();
        avisar(pedida > items[i].stock ? `Solo hay ${items[i].stock} unidad(es) disponible(s) de ${items[i].nombre}; se ajustó la cantidad.` : '');
    }
});
document.getElementById('form-venta').addEventListener('submit', e => {
    if (!items.length) {
        e.preventDefault();
        avisar('Agrega al menos un producto a la venta.');
        selProd.focus();
    }
});
document.getElementById('btn-cliente-nuevo').addEventListener('click', () => {
    const c = document.getElementById('campo-cliente-nuevo');
    c.style.display = c.style.display === 'none' ? '' : 'none';
    if (c.style.display === '') { document.getElementById('cliente_id').value = ''; c.querySelector('input').focus(); }
});
render();
</script>
@endpush
@endsection
