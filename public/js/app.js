// Tropical Fish — utilidades de interfaz

// Confirmación en formularios con data-confirm
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form.dataset && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
    }
});

// Líneas dinámicas para entradas (y formularios similares)
function inicializarLineas(tablaId, tplId, btnId, totalId, itemsPrevios) {
    const tabla = document.getElementById(tablaId).querySelector('tbody');
    const tpl = document.getElementById(tplId);
    const btn = document.getElementById(btnId);
    const total = document.getElementById(totalId);
    let idx = 0;

    function recalcular() {
        let suma = 0;
        tabla.querySelectorAll('tr').forEach(tr => {
            const cant = parseFloat(tr.querySelector('.item-cantidad')?.value) || 0;
            const precio = parseFloat(tr.querySelector('.item-precio')?.value) || 0;
            const sub = cant * precio;
            const celda = tr.querySelector('.item-subtotal');
            if (celda) celda.textContent = 'Bs ' + sub.toFixed(2).replace('.', ',');
            suma += sub;
        });
        if (total) total.textContent = 'Bs ' + suma.toFixed(2).replace('.', ',');
    }

    function agregar(datos) {
        const fila = tpl.content.cloneNode(true);
        fila.querySelectorAll('[name]').forEach(el => {
            el.name = el.name.replace('IDX', idx);
        });
        const tr = fila.querySelector('tr');
        tabla.appendChild(tr);
        if (datos) {
            tr.querySelector('.item-producto').value = datos.producto_id;
            tr.querySelector('.item-cantidad').value = datos.cantidad;
            tr.querySelector('.item-precio').value = datos.precio_compra;
        }
        tr.querySelector('.quitar-item').addEventListener('click', () => { tr.remove(); recalcular(); });
        tr.addEventListener('input', recalcular);
        idx++;
        recalcular();
    }

    btn.addEventListener('click', () => agregar());

    if (itemsPrevios && itemsPrevios.length) {
        itemsPrevios.forEach(d => agregar(d));
    } else {
        agregar();
    }
}

/* =====================================================================
 * Validación de formularios en tiempo real (PB-15, HU-02)
 * ---------------------------------------------------------------------
 * - Muestra el error DEBAJO de cada campo mientras el usuario escribe,
 *   en español, en lugar de solo un aviso arriba de la página.
 * - Usa los atributos del campo: required, minlength, maxlength, min,
 *   max, step, type, y estos data-* propios:
 *     data-patron / data-msg-patron   expresión regular (con Unicode)
 *     data-sin-espacios               rechaza espacios
 *     data-minusculas / data-mayusculas  convierte al escribir
 *     data-limpiar="regex"            quita caracteres antes de validar
 *     data-igual-a="id"               debe coincidir con otro campo
 *     data-despues-de="name"          fecha >= otra fecha del formulario
 *     data-no-futuro                  fecha <= hoy
 *     data-politica-clave             política de contraseñas (lista)
 *     data-extension="csv"            extensión del archivo
 *     data-msg-required, data-msg-*   mensajes personalizados
 * - Al volver del servidor con errores, los pone junto a su campo y
 *   recupera lo escrito (window.TF_ERRORES / window.TF_OLD).
 * - Formularios con data-sin-validar se ignoran.
 * ===================================================================== */
(function () {
    const SIMBOLO = /[^\p{L}\d\s]/u;
    const COMUNES = ['password', 'contraseña', 'contrasena', 'qwerty', '12345678', '123456789',
        'tropicalfish', 'tropical', 'acuario', 'admin', 'administrador', 'vendedor'];
    const REGLAS_CLAVE = {
        largo: v => v.length >= 8 && v.length <= 64,
        mayuscula: v => /\p{Lu}/u.test(v),
        minuscula: v => /\p{Ll}/u.test(v),
        numero: v => /\d/.test(v),
        simbolo: v => SIMBOLO.test(v),
        espacios: v => v !== '' && !/\s/u.test(v),
        usuario: (v, u) => !u || u.length < 3 || !v.toLowerCase().includes(u.toLowerCase()),
    };

    const esCampo = el => el && el.matches && el.matches('input, select, textarea')
        && !['hidden', 'submit', 'button', 'reset', 'image'].includes(el.type)
        && !el.disabled && !el.closest('.senuelo') && !el.closest('[data-sin-validar]');

    const etiqueta = el => {
        const lab = el.id && el.form ? el.form.querySelector(`label[for="${el.id}"]`) : null;
        return lab ? lab.textContent.replace(/[*:]|\(.*?\)/g, '').trim() : '';
    };

    function contenedorMensaje(el) {
        if (el.type === 'radio') return el.closest('.opciones-pastilla, .segmentado') || el.closest('label') || el;
        if (el.type === 'file') return el.closest('.subir-csv') || el.closest('label') || el;
        if (el.type === 'checkbox') return el.closest('.check-linea, .campo-check') || el;
        return el.closest('.campo-clave') || el;
    }

    function mostrar(el, msg) {
        const ancla = contenedorMensaje(el);
        let box = el._tfMsg;
        if (!box) {
            box = document.createElement('small');
            box.className = 'msg-campo';
            box.id = (el.id || el.name.replace(/\W/g, '') + Math.random().toString(36).slice(2, 6)) + '-msg';
            box.setAttribute('aria-live', 'polite');
            ancla.insertAdjacentElement('afterend', box);
            el._tfMsg = box;
            el.setAttribute('aria-describedby', box.id);
        }
        box.textContent = msg || '';
        box.hidden = !msg;
        el.classList.toggle('invalido', !!msg);
        el.classList.toggle('valido', !msg && el.value !== '' && el._tfTocado === true);
        el.setAttribute('aria-invalid', msg ? 'true' : 'false');
    }

    function errorDe(el) {
        const d = el.dataset;
        const form = el.form;
        let v = el.value;
        const esClave = el.type === 'password';

        if (el.type === 'radio') {
            const grupo = form ? form.querySelectorAll(`input[type=radio][name="${el.name}"]`) : [el];
            const req = [...grupo].some(r => r.required);
            return req && ![...grupo].some(r => r.checked) ? (d.msgRequired || 'Selecciona una opción.') : '';
        }
        if (el.type === 'checkbox') {
            return el.required && !el.checked ? (d.msgRequired || 'Debes marcar esta casilla.') : '';
        }
        if (el.type === 'file') {
            if (el.required && !el.files.length) return d.msgRequired || 'Selecciona un archivo.';
            if (el.files.length && d.extension) {
                const ext = el.files[0].name.split('.').pop().toLowerCase();
                if (ext !== d.extension.toLowerCase()) return `El archivo debe tener extensión .${d.extension}.`;
            }
            if (el.files.length && d.maxKb && el.files[0].size > d.maxKb * 1024) {
                return `El archivo no puede pesar más de ${Math.round(d.maxKb / 1024)} MB.`;
            }
            return '';
        }
        if (el.type === 'number' && el.validity && el.validity.badInput) {
            return 'Ingresa un número válido (usa punto para decimales).';
        }

        const vacio = esClave ? v === '' : v.trim() === '';
        if (vacio) {
            if (el.required) {
                if (el.tagName === 'SELECT') return d.msgRequired || 'Selecciona una opción.';
                return d.msgRequired || (etiqueta(el) ? `${etiqueta(el)}: este dato es obligatorio.` : 'Este dato es obligatorio.');
            }
            if (d.igualA) {
                const otro = document.getElementById(d.igualA);
                if (otro && otro.value !== '') return d.msgRequired || 'Repite la contraseña.';
            }
            return '';
        }

        if (d.requiereSeleccion !== undefined && el !== document.activeElement) {
            const oculto = el.parentElement.querySelector('input[type=hidden]');
            if (oculto && !oculto.value) return 'Elige el producto de la lista.';
        }
        if (d.sinEspacios !== undefined && /\s/.test(v)) return 'No se permiten espacios.';
        if (d.limpiar) v = v.replace(new RegExp(d.limpiar, 'g'), '');
        if (!esClave && el.tagName !== 'SELECT') v = v.trim();

        if (el.minLength > 0 && v.length < el.minLength) return `Debe tener al menos ${el.minLength} caracteres (lleva ${v.length}).`;
        if (el.maxLength > 0 && v.length > el.maxLength) return `No puede tener más de ${el.maxLength} caracteres.`;

        if (d.patron) {
            let re;
            try { re = new RegExp(d.patron, 'u'); } catch (e) { re = null; }
            if (re && !re.test(v)) return d.msgPatron || 'El formato no es válido.';
        }

        if (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) {
            return 'Correo no válido (ej. nombre@correo.com).';
        }

        if (el.type === 'number') {
            const n = Number(v);
            if (!Number.isFinite(n)) return 'Ingresa un número válido.';
            if (el.min !== '' && n < Number(el.min)) {
                return d.msgMin || (Number(el.min) === 0 ? 'No puede ser negativo.' : `Debe ser como mínimo ${el.min}.`);
            }
            if (el.max !== '' && n > Number(el.max)) return d.msgMax || `No puede ser mayor que ${el.max}.`;
            const step = el.step && el.step !== 'any' ? Number(el.step) : 1;
            if (step === 1 && !Number.isInteger(n)) return 'Debe ser un número entero (sin decimales).';
            if (step < 1) {
                const dec = (v.split('.')[1] || '').length;
                const permitidos = (String(step).split('.')[1] || '').length;
                if (dec > permitidos) return `Usa como máximo ${permitidos} decimal(es).`;
            }
        }

        if (el.type === 'date') {
            if (d.noFuturo !== undefined) {
                const hoy = new Date();
                const iso = new Date(hoy.getTime() - hoy.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
                if (v > iso) return 'La fecha no puede ser posterior a hoy.';
            }
            if (d.despuesDe && form) {
                const ini = form.querySelector(`[name="${d.despuesDe}"]`);
                if (ini && ini.value && v < ini.value) return d.msgDespues || 'Esta fecha no puede ser anterior a la fecha de inicio.';
            }
        }

        if (d.igualA) {
            const otro = document.getElementById(d.igualA);
            if (otro && otro.value !== el.value) return d.msgIgual || 'Los valores no coinciden.';
        }

        if (d.politicaClave !== undefined) {
            const u = d.usuarioDe ? (document.getElementById(d.usuarioDe) || {}).value : '';
            const falla = Object.keys(REGLAS_CLAVE).filter(k => !REGLAS_CLAVE[k](el.value, (u || '').trim()));
            if (falla.length) return 'La contraseña todavía no cumple todos los requisitos de la lista.';
            const base = el.value.toLowerCase();
            const comun = COMUNES.find(c => base.includes(c));
            if (comun) return `Es demasiado fácil de adivinar (contiene «${comun}»). Elige otra.`;
        }
        return '';
    }

    function validar(el, forzar) {
        if (!esCampo(el)) return true;
        // Un grupo de radios se valida una sola vez, con su primer botón
        if (el.type === 'radio' && el.form) el = el.form.querySelector(`input[type=radio][name="${el.name}"]`) || el;
        if (forzar) el._tfTocado = true;
        if (!el._tfTocado) return true;
        const msg = errorDe(el);
        mostrar(el, msg);
        return !msg;
    }

    /* ---------- contraseña: lista de requisitos + medidor ---------- */
    function actualizarReglasClave(el) {
        const lista = el.form && el.form.querySelector(`[data-reglas-de="${el.id}"]`);
        const medidor = el.form && el.form.querySelector(`[data-medidor-de="${el.id}"]`);
        const u = el.dataset.usuarioDe ? (document.getElementById(el.dataset.usuarioDe) || {}).value : '';
        let ok = 0;
        const total = Object.keys(REGLAS_CLAVE).length;
        Object.entries(REGLAS_CLAVE).forEach(([k, fn]) => {
            const cumple = el.value !== '' && fn(el.value, (u || '').trim());
            if (cumple) ok++;
            const li = lista && lista.querySelector(`[data-regla="${k}"]`);
            if (li) {
                li.classList.toggle('cumple', cumple);
                li.classList.toggle('falla', el.value !== '' && !cumple);
            }
        });
        if (medidor) {
            medidor.hidden = el.value === '';
            const pct = Math.round((ok / total) * 100);
            const barra = medidor.querySelector('span');
            barra.style.width = pct + '%';
            medidor.dataset.nivel = pct < 60 ? 'debil' : pct < 100 ? 'media' : 'fuerte';
            medidor.title = pct < 60 ? 'Débil' : pct < 100 ? 'Casi lista' : 'Segura';
        }
    }

    /* ---------- recuperar lo escrito y los errores del servidor ---------- */
    function rutaDe(form) {
        try { return new URL(form.getAttribute('action') || location.href, location.href).pathname; }
        catch (e) { return form.getAttribute('action') || ''; }
    }

    // {productos: {5: {precio: 1}}} → {"productos[5][precio]": 1}
    function aplanar(obj, prefijo, out) {
        out = out || {};
        Object.entries(obj || {}).forEach(([k, v]) => {
            const nombre = prefijo ? `${prefijo}[${k}]` : k;
            if (v && typeof v === 'object' && !Array.isArray(v)) aplanar(v, nombre, out);
            else out[nombre] = v;
        });
        return out;
    }

    function campoPorClave(form, clave) {
        const partes = clave.split('.');
        if (partes.length > 2 || (partes.length === 2 && !/^\d+$/.test(partes[1]))) {
            const nombre = partes[0] + partes.slice(1).map(p => `[${p}]`).join('');
            const el = form.querySelector(`[name="${nombre}"]`);
            if (el) return el;
        }
        if (!clave.includes('.')) {
            return form.querySelector(`[name="${clave}"]:not([type=hidden])`)
                || form.querySelector(`[name="${clave}[]"]`);
        }
        const [base, idx] = clave.split('.');
        const lista = form.querySelectorAll(`[name="${base}[]"]`);
        return lista[Number(idx)] || null;
    }

    function restaurarValor(el, valor) {
        if (valor === null || valor === undefined || typeof valor === 'object') return;
        if (el.type === 'password' || el.type === 'file') return;
        if (el.type === 'checkbox' || el.type === 'radio') {
            el.checked = String(el.value) === String(valor);
        } else if (el.tagName === 'SELECT') {
            if ([...el.options].some(o => o.value === String(valor))) el.value = String(valor);
            else el.dataset.valorPendiente = String(valor);
        } else {
            el.value = valor;
        }
    }

    function formularioDestino(forms) {
        const old = window.TF_OLD || {};
        if (old._origen) {
            const candidatos = forms.filter(fm => rutaDe(fm) === old._origen);
            if (candidatos.length > 1) {
                // Varias filas con la misma acción (editar línea/retiro): se elige
                // la que tiene los mismos identificadores ocultos (id_detalle...)
                const exacto = candidatos.find(fm => [...fm.querySelectorAll('input[type=hidden][name]')]
                    .filter(h => !h.name.startsWith('_') && h.name in old)
                    .every(h => String(old[h.name]) === h.value));
                if (exacto) return exacto;
            }
            if (candidatos.length) return candidatos[0];
        }
        const hayDatos = Object.keys(old).length || Object.keys(window.TF_ERRORES || {}).length;
        return hayDatos ? (forms.find(f => f.hasAttribute('data-form-principal')) || null) : null;
    }

    function aplicarRespuestaServidor(forms) {
        const destino = formularioDestino(forms)
            || document.querySelector('form[data-form-principal]');
        const alertas = document.querySelectorAll('[data-alerta-form]');
        if (!destino) return;

        // Abre el panel desplegable si el formulario está dentro de uno
        const det = destino.closest('details');
        if (det && (alertas.length || Object.keys(window.TF_ERRORES || {}).length)) det.open = true;

        // Mueve los avisos de error junto al formulario
        if (alertas.length && !destino.contains(alertas[0])) {
            const ref = destino.querySelector('input[name="_token"]');
            [...alertas].reverse().forEach(a => (ref ? ref.after(a) : destino.prepend(a)));
        }

        const old = window.TF_OLD || {};
        const usaOld = old._origen ? rutaDe(destino) === old._origen : true;
        if (usaOld) {
            const planos = aplanar(old);
            Object.entries(planos).forEach(([k, v]) => {
                if (k.startsWith('_')) return;
                destino.querySelectorAll(`[name="${k}"]`).forEach(el => {
                    if (el.type === 'radio' || el.type === 'checkbox') restaurarValor(el, v);
                    else if (el.type !== 'hidden') restaurarValor(el, v);
                });
                // Casillas no marcadas no viajan: desmarcar si no vino
            });
            destino.querySelectorAll('input[type=checkbox][name]').forEach(cb => {
                if (Object.keys(old).length && !(cb.name in planos) && !cb.name.endsWith('[]')) cb.checked = false;
            });
        }

        const resumen = destino.querySelector('[data-resumen-errores]');
        const sinCampo = [];
        let primero = null;
        Object.entries(window.TF_ERRORES || {}).forEach(([clave, msgs]) => {
            const el = campoPorClave(destino, clave);
            const msg = Array.isArray(msgs) ? msgs[0] : String(msgs);
            if (el && esCampo(el)) {
                el._tfTocado = true;
                el._tfErrorServidor = msg;
                mostrar(el, msg);
                if (!primero) primero = el;
            } else {
                sinCampo.push(msg);
            }
        });
        if (resumen && sinCampo.length) {
            const ul = document.createElement('ul');
            sinCampo.forEach(m => { const li = document.createElement('li'); li.textContent = m; ul.appendChild(li); });
            resumen.appendChild(ul);
        }
        const foco = primero || destino.querySelector('[data-alerta-form]');
        if (foco) {
            foco.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (primero) setTimeout(() => primero.focus({ preventScroll: true }), 250);
        }
    }

    /* ---------- inicialización ---------- */
    function initFormulario(form) {
        form.noValidate = true;
        if (!form.querySelector('input[name="_origen"]')) {
            const h = document.createElement('input');
            h.type = 'hidden';
            h.name = '_origen';
            h.value = rutaDe(form);
            form.appendChild(h);
        }

        form.addEventListener('input', e => {
            const el = e.target;
            if (!esCampo(el)) return;
            if (el.dataset.minusculas !== undefined && el.value !== el.value.toLowerCase()) {
                const p = el.selectionStart; el.value = el.value.toLowerCase(); el.setSelectionRange(p, p);
            }
            if (el.dataset.mayusculas !== undefined && el.value !== el.value.toUpperCase()) {
                const p = el.selectionStart; el.value = el.value.toUpperCase(); el.setSelectionRange(p, p);
            }
            if (el._tfErrorServidor) el._tfErrorServidor = null;
            if (el.dataset.politicaClave !== undefined) { el._tfTocado = true; actualizarReglasClave(el); }
            // En tiempo real: valida mientras escribe (desde la 1ª tecla)
            el._tfTocado = true;
            validar(el);
            // Campos que dependen de este (confirmación, fechas, usuario en la clave)
            form.querySelectorAll(`[data-igual-a="${el.id}"], [data-despues-de="${el.name}"], [data-usuario-de="${el.id}"]`)
                .forEach(dep => {
                    if (dep.dataset.politicaClave !== undefined) actualizarReglasClave(dep);
                    if (dep._tfTocado || dep.value !== '') validar(dep, true);
                });
        });
        form.addEventListener('change', e => { if (esCampo(e.target)) validar(e.target, true); });
        form.addEventListener('focusout', e => {
            const el = e.target;
            if (!esCampo(el)) return;
            // Resistencia a espacios: recorta y colapsa espacios dobles al salir
            if (el.tagName === 'INPUT' && ['text', 'tel', 'email', 'search'].includes(el.type) && el.value) {
                const limpio = el.value.trim().replace(/\s{2,}/g, ' ');
                if (limpio !== el.value) el.value = limpio;
            }
            if (el.value !== '' || el._tfTocado) validar(el, true);
        });

        form._tfInit = true;
    }

    function alEnviar(form, e) {
        {
            const campos = [...form.querySelectorAll('input, select, textarea')].filter(esCampo);
            let primero = null;
            campos.forEach(el => {
                if (el.type === 'text' || el.type === 'tel' || el.type === 'email') {
                    el.value = el.value.trim().replace(/\s{2,}/g, ' ');
                }
                if (!validar(el, true) && !primero) primero = el;
            });
            const aviso = form.querySelector('.form-aviso') || (() => {
                const div = document.createElement('div');
                div.className = 'form-aviso';
                div.setAttribute('role', 'alert');
                const acciones = form.querySelector('.form-acciones') || form.querySelector('[type=submit]');
                if (acciones) acciones.insertAdjacentElement('beforebegin', div);
                return div;
            })();
            if (primero) {
                e.preventDefault();
                e.stopImmediatePropagation();
                const n = campos.filter(c => c.classList.contains('invalido')).length;
                aviso.textContent = n === 1 ? 'Hay 1 dato por corregir (marcado en rojo).' : `Hay ${n} datos por corregir (marcados en rojo).`;
                aviso.hidden = false;
                primero.focus();
                primero.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            aviso.hidden = true;
            // Evita el doble envío (p. ej. registrar dos veces la misma venta)
            setTimeout(() => {
                if (e.defaultPrevented) return;
                form.querySelectorAll('[type=submit]').forEach(b => {
                    b.disabled = true;
                    b.dataset.textoOriginal = b.textContent;
                    b.textContent = 'Procesando…';
                });
            }, 0);
        }
    }

    // Se escucha en fase de captura del documento: corre ANTES que cualquier
    // otro manejador del formulario (p. ej. las confirmaciones data-confirmar).
    document.addEventListener('submit', e => {
        if (e.target && e.target._tfInit) alEnviar(e.target, e);
    }, true);

    function initClaves() {
        document.querySelectorAll('[data-ver-clave]').forEach(btn => {
            btn.addEventListener('click', () => {
                const inp = document.getElementById(btn.dataset.verClave);
                if (!inp) return;
                const ver = inp.type === 'password';
                inp.type = ver ? 'text' : 'password';
                btn.textContent = ver ? 'Ocultar' : 'Ver';
                btn.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
                inp.focus();
            });
        });
        // Aviso de Bloq Mayús activado
        document.querySelectorAll('[data-aviso-mayus]').forEach(inp => {
            const aviso = document.createElement('small');
            aviso.className = 'aviso-mayus';
            aviso.textContent = 'Bloq Mayús está activado.';
            aviso.hidden = true;
            (inp.closest('.campo-clave') || inp).insertAdjacentElement('afterend', aviso);
            const rev = e => { if (e.getModifierState) aviso.hidden = !e.getModifierState('CapsLock'); };
            inp.addEventListener('keydown', rev);
            inp.addEventListener('keyup', rev);
            inp.addEventListener('blur', () => { aviso.hidden = true; });
        });
    }

    // Permite a scripts de cada página restaurar un <select> que carga opciones después
    window.TF = window.TF || {};
    window.TF.restaurarSelect = sel => {
        if (sel && sel.dataset.valorPendiente) {
            sel.value = sel.dataset.valorPendiente;
            delete sel.dataset.valorPendiente;
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        const forms = [...document.querySelectorAll('form')]
            .filter(f => (f.method || '').toLowerCase() === 'post' && !f.hasAttribute('data-sin-validar'));
        forms.forEach(initFormulario);
        initClaves();
        aplicarRespuestaServidor(forms);
    });
})();
