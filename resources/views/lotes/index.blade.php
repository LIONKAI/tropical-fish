@extends('layouts.app')

@section('contenido')
@php $esAdmin = auth()->user()->esAdmin(); @endphp
<div class="card">
    <div class="card-head">
        <h2>Lotes de peces recibidos</h2>
        @if ($esAdmin)
            <a class="btn btn-primary btn-sm" href="{{ url('lotes/crear') }}">+ Recibir lote</a>
        @endif
    </div>

    <form class="toolbar" method="get" action="{{ url('lotes') }}">
        <div class="campo">
            <label for="q">Buscar</label>
            <input type="text" id="q" name="q" value="{{ $filtros['q'] }}" placeholder="Código de lote o especie...">
        </div>
        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                <option value="activos" {{ $filtros['estado'] === 'activos' ? 'selected' : '' }}>Con disponibles</option>
                <option value="tratamiento" {{ $filtros['estado'] === 'tratamiento' ? 'selected' : '' }}>En tratamiento</option>
                <option value="agotados" {{ $filtros['estado'] === 'agotados' ? 'selected' : '' }}>Agotados</option>
            </select>
        </div>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn btn-sm" href="{{ url('lotes') }}">Limpiar</a>
    </form>

    <div class="tabla-responsive">
    <table>
        <thead>
            <tr>
                <th>Código</th><th>Especie</th><th>Proveedor</th><th>Recepción</th>
                <th class="num">Inicial</th><th class="num">Retirados</th><th class="num">Disponibles</th>
                <th>pH</th><th>Estado</th><th></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($lotes as $l)
            <tr>
                <td><a href="{{ url("lotes/ver/{$l->id_lote}") }}"><strong>{{ $l->codigo_lote }}</strong></a></td>
                <td>{{ $l->especie }}</td>
                <td>{{ $l->proveedor }}</td>
                <td>{{ date('d/m/Y', strtotime($l->fecha_recepcion)) }}</td>
                <td class="num">{{ $l->cantidad_inicial }}</td>
                <td class="num">{{ $l->cantidad_retirada }}</td>
                <td class="num">
                    @if ($l->disponibles <= 0)
                        <span class="badge badge-error">0</span>
                    @else
                        <strong>{{ $l->disponibles }}</strong>
                    @endif
                </td>
                <td>{{ $l->ph_agua !== null ? number_format($l->ph_agua, 2) : '—' }}</td>
                <td>
                    <span class="badge {{ $l->estado === 'activo' ? 'badge-ok' : 'badge-error' }}">{{ ucfirst($l->estado) }}</span>
                    @if ($l->en_tratamiento)<span class="badge badge-aviso">Tratamiento</span>@endif
                </td>
                <td class="num">
                    <a class="btn btn-sm" href="{{ url("lotes/ver/{$l->id_lote}") }}">Ver</a>
                    @if ($esAdmin)<a class="btn btn-sm" href="{{ url("lotes/editar/{$l->id_lote}") }}">Editar</a>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="10" class="vacio">No hay lotes registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
