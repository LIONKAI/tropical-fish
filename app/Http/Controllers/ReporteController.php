<?php

namespace App\Http\Controllers;

use App\Models\Reporte;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reportes operativos (CDU-12, HU-13, HU-14: RF-02, RF-17, RF-18,
 * RF-19, RNF-13). Todos exportables a CSV e imprimibles.
 * Solo administrador.
 */
class ReporteController extends Controller
{
    public function index(): View
    {
        return view('reportes.index', ['titulo' => 'Reportes']);
    }

    public function masVendidos(Request $request): View|StreamedResponse
    {
        $desde = $request->query('desde');
        $hasta = $request->query('hasta');
        $datos = Reporte::masVendidos($desde, $hasta);

        if ($request->query('exportar') === 'csv') {
            return $this->csv('productos_mas_vendidos',
                ['Codigo', 'Producto', 'Categoria', 'Unidades vendidas', 'Nro ventas', 'Monto total (Bs)'],
                array_map(fn ($r) => [$r->codigo, $r->nombre, $r->categoria, $r->unidades_vendidas, $r->numero_ventas, $r->monto_total], $datos));
        }

        return view('reportes.mas_vendidos', [
            'titulo' => 'Productos más vendidos', 'datos' => $datos,
            'desde' => $desde, 'hasta' => $hasta,
        ]);
    }

    public function stockCritico(Request $request): View|StreamedResponse
    {
        $datos = Reporte::stockCritico();
        if ($request->query('exportar') === 'csv') {
            return $this->csv('stock_critico',
                ['Codigo', 'Producto', 'Categoria', 'Stock', 'Stock minimo', 'Proveedor', 'Telefono'],
                array_map(fn ($r) => [$r->codigo, $r->nombre, $r->categoria, $r->stock, $r->stock_minimo, $r->proveedor, $r->telefono_proveedor], $datos));
        }

        return view('reportes.stock_critico', ['titulo' => 'Stock crítico', 'datos' => $datos]);
    }

    public function historialVentas(Request $request): View|StreamedResponse
    {
        $filtros = [
            'desde' => $request->query('desde', ''),
            'hasta' => $request->query('hasta', ''),
            'forma_pago' => $request->query('forma_pago', ''),
            'canal' => $request->query('canal', ''),
        ];
        $datos = Reporte::historialVentas($filtros);
        if ($request->query('exportar') === 'csv') {
            return $this->csv('historial_ventas',
                ['Nro', 'Fecha', 'Usuario', 'Cliente', 'Forma de pago', 'Canal', 'Total (Bs)'],
                array_map(fn ($r) => [$r->id, $r->fecha, $r->usuario, $r->cliente, $r->forma_pago, $r->canal, $r->total], $datos));
        }

        return view('reportes.historial_ventas', [
            'titulo' => 'Historial de ventas', 'datos' => $datos,
            'filtros' => $filtros,
            'total' => array_sum(array_column($datos, 'total')),
        ]);
    }

    public function retirosLote(Request $request): View|StreamedResponse
    {
        $datos = Reporte::retirosPorLote();
        if ($request->query('exportar') === 'csv') {
            return $this->csv('retiros_por_lote',
                ['Lote', 'Producto', 'Proveedor', 'Fecha recepcion', 'Cantidad inicial', 'Total retirado', '% retirado', 'Nro retiros'],
                array_map(fn ($r) => [$r->codigo_lote, $r->producto, $r->proveedor, $r->fecha_recepcion, $r->cantidad_inicial, $r->total_retirado, $r->porcentaje_retirado, $r->numero_retiros], $datos));
        }

        return view('reportes.retiros_lote', ['titulo' => 'Unidades retiradas por lote', 'datos' => $datos]);
    }

    public function controlEspecial(Request $request): View|StreamedResponse
    {
        $datos = Reporte::controlEspecial();
        if ($request->query('exportar') === 'csv') {
            return $this->csv('productos_control_especial',
                ['Codigo', 'Producto', 'Categoria', 'Stock', 'Nota de control', 'Vencimiento'],
                array_map(fn ($r) => [$r->codigo, $r->nombre, $r->categoria, $r->stock, $r->nota_control, $r->fecha_vencimiento], $datos));
        }

        return view('reportes.control_especial', ['titulo' => 'Productos con control especial', 'datos' => $datos]);
    }

    /** Descarga un CSV con BOM UTF-8 para que Excel lo abra bien (RNF-13). */
    private function csv(string $nombre, array $cabecera, array $filas): StreamedResponse
    {
        return response()->streamDownload(function () use ($cabecera, $filas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $cabecera, ';');
            foreach ($filas as $f) {
                fputcsv($out, $f, ';');
            }
            fclose($out);
        }, $nombre.'_'.date('Ymd_His').'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}
