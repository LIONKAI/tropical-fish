<?php

/**
 * DashboardController — Panel principal con resumen del negocio
 * y la alerta de stock crítico (RF-02, RF-18, HU-13).
 */
class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requiereAuth();

        $producto = new Producto();
        $venta    = new Venta();
        $reporte  = new Reporte();

        $this->render('dashboard', [
            'titulo'        => 'Panel principal',
            'stockCritico'  => $reporte->stockCritico(),
            'numCritico'    => $producto->contarStockCritico(),
            'totalHoy'      => $venta->totalDelDia(),
            'mes'           => $venta->ventasDelMes(),
            'numProductos'  => count($producto->listar()),
            'vencimientos'  => $reporte->controlEspecial(),
        ]);
    }
}
