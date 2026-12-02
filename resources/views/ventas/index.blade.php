@extends('layouts.app')

@section('titulo', 'Ventas')
@section('miga'){!! '<a href="'.route('inicio').'">Inicio</a> / <b>Ventas</b>' !!}@endsection
@section('contenido')
<div class="encabezado-pagina">
    <h1>Ventas</h1>
    <a class="btn btn-primario" href="{{ route('ventas.create') }}"><x-icono n="mas" tam="15" /> Nueva venta</a>
</div>

<div class="tarjeta">
    @php
        $hoy = now()->toDateString();
        $rapidos = ['Hoy' => [$hoy, $hoy], 'Esta semana' => [now()->startOfWeek()->toDateString(), $hoy], 'Este mes' => [now()->startOfMonth()->toDateString(), $hoy]];
    @endphp
    <div class="filtros-rapidos">
        <span style="color:var(--texto-suave);">Ver:</span>
        @foreach($rapidos as $txt => [$d, $h])
            <a class="btn btn-sm {{ request('desde') === $d && request('hasta') === $h ? 'btn-primario' : 'btn-secundario' }}"
               href="{{ route('ventas.index', array_filter(array_merge(request()->only(['forma_pago', 'canal']), ['desde' => $d, 'hasta' => $h]))) }}">{{ $txt }}</a>
        @endforeach
        <a class="btn btn-sm btn-secundario" href="{{ route('ventas.index') }}">Todo</a>
    </div>
    <form method="GET" action="{{ route('ventas.index') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <label>Desde <input type="date" name="desde" value="{{ request('desde') }}" style="padding:7px 10px; border:1px solid var(--borde); border-radius:7px;"></label>
        <label>Hasta <input type="date" name="hasta" value="{{ request('hasta') }}" style="padding:7px 10px; border:1px solid var(--borde); border-radius:7px;"></label>
        <select name="forma_pago" style="padding:9px 12px; border:1px solid var(--borde); border-radius:7px;">
            <option value="">Forma de pago</option>
            <option value="efectivo" @selected(request('forma_pago') === 'efectivo')>Efectivo</option>
            <option value="qr" @selected(request('forma_pago') === 'qr')>QR</option>
        </select>
        <select name="canal" style="padding:9px 12px; border:1px solid var(--borde); border-radius:7px;">
            <option value="">Canal</option>
            @foreach(['presencial','whatsapp','facebook','tiktok','instagram','otro'] as $c)
            <option value="{{ $c }}" @selected(request('canal') === $c)>{{ ucfirst($c) }}</option>
            @endforeach
        </select>
        <button class="btn btn-secundario" type="submit">Filtrar</button>
    </form>
</div>

<div class="tarjeta tabla-responsive">
    <table class="tabla">
        <thead>
            <tr><th>Código</th><th>Fecha</th><th>Cliente</th><th>Vendedor</th><th>Pago</th><th>Canal</th><th style="text-align:right">Total</th><th>Estado</th><th class="acciones">Acciones</th></tr>
        </thead>
        <tbody>
            @forelse($ventas as $v)
            <tr>
                <td><a href="{{ route('ventas.show', $v) }}"><b>{{ $v->codigo }}</b></a></td>
                <td>{{ $v->fecha->format('d/m/Y H:i') }}</td>
                <td>{{ $v->cliente->nombre ?? 'Cliente general' }}</td>
                <td>{{ $v->usuario->usuario }}</td>
                <td>{{ $v->forma_pago === 'qr' ? 'QR' : 'Efectivo' }}</td>
                <td>{{ ucfirst($v->canal) }}</td>
                <td style="text-align:right">Bs {{ number_format($v->total, 2, ',', '.') }}</td>
                <td><span class="badge badge-{{ $v->estado }}">{{ ucfirst($v->estado) }}</span></td>
                <td class="acciones"><a class="btn btn-sm btn-secundario btn-icono" href="{{ route('ventas.show', $v) }}" title="Ver" aria-label="Ver"><x-icono n="ver" /></a>@if($v->estado === 'registrada' && auth()->user()->esAdministrador())<a class="btn btn-sm btn-secundario btn-icono" href="{{ route('ventas.edit', $v) }}" title="Editar" aria-label="Editar"><x-icono n="editar" /></a>@endif</td>
            </tr>
            @empty
            <tr><td colspan="9" class="vacio">No hay ventas en el periodo seleccionado</td></tr>
            @endforelse
        </tbody>
    </table>
    <div style="display:flex; justify-content:flex-end; margin-top:10px; font-size:15px;">
        <span>Total del periodo (ventas registradas): <b>Bs {{ number_format($totalPeriodo, 2, ',', '.') }}</b></span>
    </div>
    <div class="paginacion">{{ $ventas->links() }}</div>
        <div class="leyenda"><span><x-icono n="ver" /> Ver comprobante</span><span><x-icono n="editar" /> Editar (ajusta el stock)</span></div>
</div>
@endsection
