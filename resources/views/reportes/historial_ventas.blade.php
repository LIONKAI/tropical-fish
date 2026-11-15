@extends('layouts.app')

@section('contenido')
@php $total = array_sum(array_map(fn ($r) => $r->estado === 'registrada' ? (float) $r->total : 0, $datos)); @endphp
<div class="card">
    <div class="card-head">
        <h2>Historial de ventas</h2>
        <div>
            <a class="btn btn-sm" href="{{ url('reportes/historial-ventas') . '?' . http_build_query(array_filter(array_merge($filtros, ['exportar' => 'csv']))) }}">Exportar CSV</a>
            <button class="btn btn-sm" onclick="window.print()">Imprimir</button>
            <a class="btn btn-sm" href="{{ url('reportes') }}">← Reportes</a>
        </div>
    </div>
    <form class="toolbar" method="get" action="{{ url('reportes/historial-ventas') }}">
        <div class="campo"><label for="fd">Desde</label><input type="date" id="fd" name="desde" value="{{ $filtros['desde'] }}"></div>
        <div class="campo"><label for="fh">Hasta</label><input type="date" id="fh" name="hasta" value="{{ $filtros['hasta'] }}"></div>
        <div class="campo">
            <label for="fp">Forma de pago</label>
            <select id="fp" name="forma_pago">
                <option value="">Todas</option>
                <option value="efectivo" {{ $filtros['forma_pago'] === 'efectivo' ? 'selected' : '' }}>Efectivo</option>
                <option value="qr" {{ $filtros['forma_pago'] === 'qr' ? 'selected' : '' }}>QR</option>
            </select>
        </div>
        <div class="campo">
            <label for="fc">Canal</label>
            <select id="fc" name="canal">
                <option value="">Todos</option>
                @foreach (['presencial','whatsapp','facebook','tiktok','instagram','otro'] as $c)
                    <option value="{{ $c }}" {{ $filtros['canal'] === $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo">
            <label for="fe">Estado</label>
            <select id="fe" name="estado">
                <option value="">Todas</option>
                <option value="registrada" {{ $filtros['estado'] === 'registrada' ? 'selected' : '' }}>Registrada</option>
                <option value="anulada" {{ $filtros['estado'] === 'anulada' ? 'selected' : '' }}>Anulada</option>
            </select>
        </div>
        <button class="btn" type="submit">Filtrar</button>
    </form>
    <div class="tabla-responsive">
    <table>
        <thead><tr><th>Código</th><th>Fecha</th><th>Día</th><th>Semana</th><th>Mes</th><th>Cliente</th><th>Pago</th><th>Canal</th><th>Estado</th><th>Registró</th><th class="num">Total (Bs)</th></tr></thead>
        <tbody>
        @forelse ($datos as $r)
            <tr class="{{ $r->estado === 'anulada' ? 'inactivo' : '' }}">
                <td><a href="{{ url("ventas/ver/{$r->id_venta}") }}">{{ $r->codigo }}</a></td>
                <td>{{ date('d/m/Y H:i', strtotime($r->fecha_venta)) }}</td>
                <td>{{ date('d/m', strtotime($r->dia)) }}</td>
                <td>Sem {{ substr((string) $r->semana, -2) }}</td>
                <td>{{ $r->mes }}</td>
                <td>{{ $r->cliente ?? '—' }}</td>
                <td>{{ $r->forma_pago === 'qr' ? 'QR' : 'Efectivo' }}</td>
                <td>{{ ucfirst($r->canal) }}</td>
                <td>
                    <span class="badge {{ $r->estado === 'anulada' ? 'badge-error' : 'badge-ok' }}"
                          @if ($r->motivo_anulacion) title="{{ $r->motivo_anulacion }}" @endif>
                        {{ ucfirst($r->estado) }}
                    </span>
                </td>
                <td>{{ $r->registrado_por }}</td>
                <td class="num">{{ number_format($r->total, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="11" class="vacio">No hay ventas en el periodo seleccionado.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="total-linea">Total del periodo (vigentes): {{ number_format($total, 2) }} Bs</div>
</div>
@endsection
