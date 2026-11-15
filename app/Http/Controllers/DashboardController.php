<?php

namespace App\Http\Controllers;

use App\Models\LotePeces;
use App\Models\Producto;
use App\Models\Reporte;
use App\Models\Venta;
use Illuminate\View\View;

/**
 * Panel principal con resumen del negocio
 * y la alerta de stock crítico (RF-02, RF-18, HU-13).
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard', [
            'titulo' => 'Panel principal',
            'stockCritico' => Reporte::stockCritico(),
            'numCritico' => Producto::contarStockCritico(),
            'hoy' => Venta::resumenDelDia(),
            'mes' => Venta::ventasDelMes(),
            'lotes' => LotePeces::contadoresPanel(),
            'numProductos' => count(Producto::listar()),
            'ultimasVentas' => Venta::ultimas(4),
            'vencimientos' => Reporte::controlEspecial(),
        ]);
    }
}
