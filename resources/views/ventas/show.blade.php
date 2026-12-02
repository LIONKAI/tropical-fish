@extends('layouts.app')

@section('titulo', $venta->codigo)
@section('miga'){!! '<a href="'.route('inicio').'">Inicio</a> / <a href="'.route('ventas.index').'">Ventas</a> / <b>'.$venta->codigo.'</b>' !!}@endsection
@section('contenido')
<div class="encabezado-pagina">
    <h1>Venta {{ $venta->codigo }} <span class="badge badge-{{ $venta->estado }}">{{ ucfirst($venta->estado) }}</span></h1>
</div>

<div class="tarjeta comprobante" id="comprobante" style="max-width:760px; margin:0 auto 18px;">
    <div class="comprobante-cabecera">
        <div class="marca-venta"><x-icono n="pez" tam="22" /> Tropical Fish Acuario</div>
        <div class="numero">Venta {{ $venta->codigo }}</div>
    </div>
    <div class="comprobante-datos">
        <div>Fecha: <b>{{ $venta->fecha->format('d/m/Y H:i') }}</b></div>
        <div>Vendedor: <b>{{ $venta->usuario->usuario }}</b></div>
        <div>Cliente: <b>{{ $venta->cliente ? $venta->cliente->codigo.' · '.$venta->cliente->nombre.($venta->cliente->ci ? ' (CI '.$venta->cliente->ci.')' : '') : 'Cliente general' }}</b></div>
        <div>Pago: <b>{{ $venta->forma_pago === 'qr' ? 'QR' : 'Efectivo' }}</b> &nbsp;·&nbsp; Canal: <b>{{ ['whatsapp' => 'WhatsApp', 'tiktok' => 'TikTok'][$venta->canal] ?? ucfirst($venta->canal) }}</b></div>
    </div>
    <table class="tabla">
        <thead><tr><th>Producto</th><th>Cantidad</th><th>Precio unitario</th><th style="text-align:right">Subtotal</th></tr></thead>
        <tbody>
            @foreach($venta->detalles as $d)
            <tr>
                <td>{{ $d->producto->nombre }}</td>
                <td>{{ $d->cantidad }}</td>
                <td>Bs {{ number_format($d->precio_unitario, 2, ',', '.') }}</td>
                <td style="text-align:right">Bs {{ number_format($d->subtotal, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="comprobante-total"><span>TOTAL</span><b>Bs {{ number_format($venta->total, 2, ',', '.') }}</b></div>
</div>

<div class="botones-centrados no-print">
    <a class="btn btn-secundario" href="{{ route('ventas.index') }}"><x-icono n="volver" tam="15" /> Volver al historial</a>
    <button class="btn btn-primario" onclick="window.print()"><x-icono n="imprimir" tam="15" /> Imprimir comprobante</button>
    @if($venta->estaRegistrada() && auth()->user()->esAdministrador())
    <a class="btn btn-secundario" href="{{ route('ventas.edit', $venta) }}"><x-icono n="editar" tam="15" /> Editar</a>
    <form class="acciones-form" method="POST" action="{{ route('ventas.anular', $venta) }}" data-confirm="¿Anular la venta {{ $venta->codigo }}? El stock será repuesto.">
        @csrf
        <button class="btn btn-peligro"><x-icono n="anular" tam="15" /> Anular</button>
    </form>
    @endif
</div>
@endsection
