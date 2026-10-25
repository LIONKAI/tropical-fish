@extends('layouts.app')

@section('contenido')
<div class="reporte-opciones">
    <a class="reporte-card" href="{{ url('reportes/mas-vendidos') }}">
        <h3>Productos más vendidos</h3>
        <p>Unidades vendidas, monto y número de ventas por producto, por periodo.</p>
    </a>
    <a class="reporte-card" href="{{ url('reportes/stock-critico') }}">
        <h3>Stock crítico</h3>
        <p>Productos en su stock mínimo o por debajo, con proveedor y teléfono para reponer.</p>
    </a>
    <a class="reporte-card" href="{{ url('reportes/historial-ventas') }}">
        <h3>Historial de ventas</h3>
        <p>Ventas por día, semana o mes; filtros por forma de pago y canal.</p>
    </a>
    <a class="reporte-card" href="{{ url('reportes/retiros-lote') }}">
        <h3>Unidades retiradas por lote</h3>
        <p>Total retirado, porcentaje y número de retiros de cada lote de peces.</p>
    </a>
    <a class="reporte-card" href="{{ url('reportes/control-especial') }}">
        <h3>Productos con control especial</h3>
        <p>Productos regulados con nota de control y fecha de vencimiento.</p>
    </a>
</div>
@endsection
