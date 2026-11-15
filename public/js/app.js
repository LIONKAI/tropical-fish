/* Tropical Fish — interacciones de la interfaz */

document.addEventListener('DOMContentLoaded', () => {
    // Menú lateral en pantallas pequeñas
    const toggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('abierto'));
    }

    // Confirmaciones para cambios de estado
    document.querySelectorAll('form[data-confirmar]').forEach(f => {
        f.addEventListener('submit', e => {
            if (!confirm(f.dataset.confirmar)) e.preventDefault();
        });
    });

    // Inicializa las líneas dinámicas de productos (ventas y entradas)
    document.querySelectorAll('[data-lineas]').forEach(initLineas);
});

/**
 * Selector dinámico de productos con autocompletado.
 * Espera un contenedor con:
 *   [data-lineas]          -> wrapper
 *   data-url-buscar        -> endpoint JSON de búsqueda
 *   data-modo              -> "venta" (precio_venta) | "entrada" (precio_compra)
 */
function initLineas(wrapper) {
    const lista = wrapper.querySelector('.lineas-lista');
    const btnAgregar = wrapper.querySelector('.btn-agregar-linea');
    const urlBuscar = wrapper.dataset.urlBuscar;
    const modo = wrapper.dataset.modo || 'venta';
    const totalEl = document.querySelector('[data-total]');

    function agregarLinea() {
        const div = document.createElement('div');
        div.className = 'linea-producto';
        div.innerHTML = `
            <div class="campo-buscar">
                <input type="text" class="buscar-prod" placeholder="Buscar producto por nombre o código..." autocomplete="off">
                <input type="hidden" name="id_producto[]">
                <div class="sugerencias"></div>
            </div>
            <input type="number" name="cantidad[]" min="1" value="1" placeholder="Cant.">
            <input type="number" name="${modo === 'venta' ? 'precio_unitario' : 'precio_compra'}[]" min="0" step="0.01" placeholder="Precio" class="precio-linea">
            <div class="sub-num">0.00</div>
            <button type="button" class="btn btn-sm btn-peligro btn-quitar">&times;</button>`;
        lista.appendChild(div);
        div.querySelector('.buscar-prod').focus();

        const input = div.querySelector('.buscar-prod');
        const hidden = div.querySelector('input[name="id_producto[]"]');
        const sugg = div.querySelector('.sugerencias');
        const cant = div.querySelector('input[name="cantidad[]"]');
        const precio = div.querySelector('.precio-linea');

        let timer;
        input.addEventListener('input', () => {
            hidden.value = '';
            clearTimeout(timer);
            const q = input.value.trim();
            if (q.length < 2) { sugg.style.display = 'none'; return; }
            timer = setTimeout(async () => {
                const sep = urlBuscar.includes('?') ? '&' : '?';
                const resp = await fetch(`${urlBuscar}${sep}q=${encodeURIComponent(q)}`);
                const items = await resp.json();
                sugg.innerHTML = '';
                items.forEach(p => {
                    const op = document.createElement('div');
                    op.innerHTML = `${p.codigo} — ${p.nombre}
                        <span class="texto-gris">(stock: ${p.stock_actual}${p.maneja_lotes == 1 ? ', por lotes' : ''})</span>`;
                    if (p.stock_actual <= 0) op.classList.add('sin-stock');
                    op.addEventListener('mousedown', () => {
                        hidden.value = p.id_producto;
                        input.value = `${p.codigo} — ${p.nombre}`;
                        if (modo === 'venta') precio.value = p.precio_venta;
                        sugg.style.display = 'none';
                        recalcular();
                    });
                    sugg.appendChild(op);
                });
                sugg.style.display = items.length ? 'block' : 'none';
            }, 220);
        });
        input.addEventListener('blur', () => setTimeout(() => sugg.style.display = 'none', 200));

        const recalcular = () => {
            const sub = (parseFloat(cant.value) || 0) * (parseFloat(precio.value) || 0);
            div.querySelector('.sub-num').textContent = sub.toFixed(2);
            if (totalEl) {
                let t = 0;
                wrapper.querySelectorAll('.sub-num').forEach(s => t += parseFloat(s.textContent) || 0);
                totalEl.textContent = t.toFixed(2);
            }
        };
        cant.addEventListener('input', recalcular);
        precio.addEventListener('input', recalcular);
        div.querySelector('.btn-quitar').addEventListener('click', () => {
            div.remove();
            if (totalEl) {
                let t = 0;
                wrapper.querySelectorAll('.sub-num').forEach(s => t += parseFloat(s.textContent) || 0);
                totalEl.textContent = t.toFixed(2);
            }
        });
    }

    btnAgregar.addEventListener('click', agregarLinea);
    agregarLinea();
}
