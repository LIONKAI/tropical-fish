@extends('layouts.app')

@section('contenido')
@php $esAdmin = auth()->user()->esAdmin(); @endphp
<div class="card">
    <div class="card-head">
        <h2>Lote {{ $l->codigo_lote }} — {{ $l->producto }}</h2>
        <div>
            @if ($esAdmin)
            <a class="btn btn-sm" href="{{ url("lotes/editar/{$l->id_lote}") }}">Editar</a>
            <form method="post" action="{{ url("lotes/estado/{$l->id_lote}") }}" style="display:inline"
                  data-confirmar="¿Cambiar el estado del lote (activo/cerrado)?">
                @csrf
                <button class="btn btn-sm">{{ $l->estado === 'activo' ? 'Cerrar lote' : 'Reabrir' }}</button>
            </form>
            @endif
            <a class="btn btn-sm" href="{{ url('lotes') }}">← Lotes</a>
        </div>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>Proveedor</small><strong>{{ $l->proveedor }}</strong></div>
        <div class="dato"><small>Recepción</small><strong>{{ date('d/m/Y', strtotime($l->fecha_recepcion)) }}</strong></div>
        <div class="dato"><small>Cantidad inicial</small><strong>{{ $l->cantidad_inicial }}</strong></div>
        <div class="dato"><small>Retirados</small><strong>{{ $l->cantidad_retirada }}</strong></div>
        <div class="dato"><small>Disponibles</small>
            <strong><span class="badge {{ $l->disponibles > 0 ? 'badge-ok' : 'badge-error' }}">{{ $l->disponibles }}</span></strong>
        </div>
        <div class="dato"><small>Estado</small>
            <strong><span class="badge {{ $l->estado === 'activo' ? 'badge-ok' : 'badge-error' }}">{{ ucfirst($l->estado) }}</span></strong>
        </div>
        <div class="dato"><small>Registrado por</small><strong>{{ $l->usuario }}</strong></div>
    </div>
    <div class="detalle-cab">
        <div class="dato"><small>pH</small><strong>{{ $l->ph_agua !== null ? number_format($l->ph_agua, 2) : '—' }}</strong></div>
        <div class="dato"><small>Temperatura</small><strong>{{ $l->temperatura_c !== null ? number_format($l->temperatura_c, 1) . ' °C' : '—' }}</strong></div>
        <div class="dato"><small>Amoníaco</small><strong>{{ $l->amoniaco_ppm !== null ? number_format($l->amoniaco_ppm, 3) . ' ppm' : '—' }}</strong></div>
        <div class="dato"><small>Nitritos</small><strong>{{ $l->nitritos_ppm !== null ? number_format($l->nitritos_ppm, 3) . ' ppm' : '—' }}</strong></div>
        <div class="dato"><small>Dureza</small><strong>{{ $l->dureza_gh !== null ? number_format($l->dureza_gh, 1) . ' °dGH' : '—' }}</strong></div>
    </div>
    @if ($l->observaciones)
        <p class="texto-gris"><strong>Observaciones:</strong> {{ $l->observaciones }}</p>
    @endif
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Registrar retiro de unidades</h2></div>
        @if ($l->disponibles <= 0)
            <p class="vacio">No quedan unidades disponibles en este lote.</p>
        @else
        <form method="post" action="{{ url("lotes/{$l->id_lote}/retiro") }}">
            @csrf
            <div class="fila">
                <div>
                    <label for="cantidad">Cantidad a retirar * (máx. {{ $l->disponibles }})</label>
                    <input type="number" id="cantidad" name="cantidad" min="1" max="{{ $l->disponibles }}" required>
                </div>
                <div>
                    <label for="observaciones">Observación (opcional)</label>
                    <input type="text" id="observaciones" name="observaciones" placeholder="Muerte, traslado, limpieza...">
                </div>
            </div>
            <div class="form-acciones">
                <button class="btn btn-primary" type="submit">Registrar retiro</button>
            </div>
        </form>
        @endif

        <h2 class="mt">Historial de retiros</h2>
        <div class="tabla-responsive">
        <table>
            <thead><tr><th>Código</th><th>Fecha</th><th class="num">Cant.</th><th>Observación</th><th>Por</th><th></th></tr></thead>
            <tbody>
            @forelse ($retiros as $r)
                <tr>
                    <td>{{ $r->codigo }}</td>
                    <td>{{ date('d/m/Y H:i', strtotime($r->fecha_retiro)) }}</td>
                    <td class="num">{{ $r->cantidad }}</td>
                    <td>{{ $r->observaciones ?? '—' }}</td>
                    <td>{{ $r->usuario }}</td>
                    <td class="num">
                        <details class="edit-inline">
                            <summary class="btn btn-sm">Editar</summary>
                            <form method="post" action="{{ url("lotes/{$l->id_lote}/retiro/actualizar") }}" class="edit-popup"
                                  data-confirmar="¿Corregir la cantidad? El stock se ajusta por diferencia.">
                                @csrf
                                <input type="hidden" name="id_retiro" value="{{ $r->id_retiro }}">
                                <input type="number" name="cantidad" min="1" value="{{ $r->cantidad }}" required>
                                <input type="text" name="observaciones" value="{{ $r->observaciones }}" placeholder="Observación">
                                <button class="btn btn-sm btn-primary" type="submit">Guardar</button>
                            </form>
                        </details>
                        <form method="post" action="{{ url("lotes/{$l->id_lote}/retiro/eliminar") }}" style="display:inline"
                              data-confirmar="¿Eliminar este retiro? Las unidades volverán al lote y al stock.">
                            @csrf
                            <input type="hidden" name="id_retiro" value="{{ $r->id_retiro }}">
                            <button class="btn btn-sm btn-peligro">Quitar</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">Sin retiros registrados.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Tratamientos aplicados</h2></div>
        @if ($esAdmin)
        <form method="post" action="{{ url("lotes/{$l->id_lote}/tratamiento") }}">
            @csrf
            <div class="fila">
                <div>
                    <label for="fecha_inicio">Fecha inicio *</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" required value="{{ date('Y-m-d') }}">
                </div>
                <div>
                    <label for="fecha_fin">Fecha fin (vacío = en curso)</label>
                    <input type="date" id="fecha_fin" name="fecha_fin">
                </div>
            </div>
            <div class="fila">
                <div>
                    <label for="id_producto_trat">Producto del catálogo</label>
                    <select id="id_producto_trat" name="id_producto">
                        <option value="0">— Ninguno / escrito abajo —</option>
                    </select>
                </div>
                <div>
                    <label for="producto_aplicado">o producto escrito</label>
                    <input type="text" id="producto_aplicado" name="producto_aplicado" placeholder="Ej. Azul de metileno">
                </div>
                <div>
                    <label for="dosis">Dosis</label>
                    <input type="text" id="dosis" name="dosis" placeholder="Ej. 2 ml por cada 10 L">
                </div>
            </div>
            <div>
                <label for="sintomas">Síntomas observados</label>
                <input type="text" id="sintomas" name="sintomas">
            </div>
            <div class="form-acciones">
                <button class="btn" type="submit">Registrar tratamiento</button>
            </div>
        </form>
        @endif

        <div class="tabla-responsive mt">
        <table>
            <thead><tr><th>Código</th><th>Inicio</th><th>Fin</th><th>Síntomas</th><th>Producto</th><th>Dosis</th></tr></thead>
            <tbody>
            @forelse ($tratamientos as $t)
                <tr>
                    <td>{{ $t->codigo }}</td>
                    <td>{{ date('d/m/Y', strtotime($t->fecha_inicio)) }}</td>
                    <td>{{ $t->fecha_fin ? date('d/m/Y', strtotime($t->fecha_fin)) : 'en curso' }}</td>
                    <td>{{ $t->sintomas ?? '—' }}</td>
                    <td>{{ $t->producto_catalogo ?? $t->producto_aplicado ?? '—' }}</td>
                    <td>{{ $t->dosis ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="vacio">Sin tratamientos registrados.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
// Productos del catálogo (no peces) para el tratamiento
document.addEventListener('DOMContentLoaded', async () => {
    const sel = document.getElementById('id_producto_trat');
    if (!sel) return;
    const resp = await fetch('{{ url('api/productos/buscar') }}?tipo=no-peces&q=');
    (await resp.json()).forEach(p => {
        const op = document.createElement('option');
        op.value = p.id_producto;
        op.textContent = `${p.codigo} — ${p.nombre}`;
        sel.appendChild(op);
    });
});
</script>
@endsection
