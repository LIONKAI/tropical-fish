<?php

namespace App\Http\Controllers;

use App\Models\Reporte;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reportes del sistema (CDU-12, RF-12, RF-17, RF-18, RF-19 + control especial).
 * Todos exportan a CSV e imprimen. Solo administrador.
 */
class ReporteController extends Controller
{
    /** Portada de reportes (mockup pág. 11): accesos a cada reporte. */
    public function index(): View
    {
        return view('reportes.index', ['titulo' => 'Reportes']);
    }

    public function masVendidos(Request $request): View|StreamedResponse
    {
        $desde = $request->query('desde', '');
        $hasta = $request->query('hasta', '');
        $datos = Reporte::masVendidos($desde ?: null, $hasta ?: null);
        if ($request->has('exportar')) {
            return $this->csv('productos_mas_vendidos.csv',
                ['Código', 'Producto', 'Categoría', 'Unidades vendidas', 'Nº ventas', 'Monto (Bs)'],
                array_map(fn ($r) => [$r->codigo, $r->nombre, $r->categoria,
                    $r->unidades_vendidas, $r->nro_ventas, number_format((float) $r->monto_vendido, 2)], $datos));
        }

        return view('reportes.mas_vendidos', [
            'titulo' => 'Productos más vendidos',
            'datos' => $datos,
            'desde' => $desde,
            'hasta' => $hasta,
        ]);
    }

    public function stockCritico(Request $request): View|StreamedResponse
    {
        $datos = Reporte::stockCritico();
        if ($request->has('exportar')) {
            return $this->csv('stock_critico.csv',
                ['Código', 'Producto', 'Categoría', 'Stock actual', 'Stock mínimo', 'Faltante'],
                array_map(fn ($r) => [$r->codigo, $r->nombre, $r->categoria,
                    $r->stock_actual, $r->stock_minimo, $r->faltante], $datos));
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
            'estado' => $request->query('estado', ''),
        ];
        $datos = Reporte::historialVentas($filtros);
        if ($request->has('exportar')) {
            return $this->csv('historial_ventas.csv',
                ['Código', 'Fecha', 'Cliente', 'Vendedor', 'Pago', 'Canal', 'Estado', 'Total (Bs)'],
                array_map(fn ($r) => [$r->codigo, $r->fecha_venta, $r->cliente ?: '—',
                    $r->registrado_por, $r->forma_pago, $r->canal, $r->estado,
                    number_format((float) $r->total, 2)], $datos));
        }

        return view('reportes.historial_ventas', [
            'titulo' => 'Historial de ventas',
            'datos' => $datos,
            'filtros' => $filtros,
        ]);
    }

    public function retirosLotes(Request $request): View|StreamedResponse
    {
        $datos = Reporte::retirosPorLote();
        if ($request->has('exportar')) {
            return $this->csv('retiros_por_lote.csv',
                ['Lote', 'Especie', 'Retiros', 'Cantidad inicial', 'Retiradas', '% retirado', 'Días desde ingreso'],
                array_map(fn ($r) => [$r->codigo_lote, $r->producto, $r->nro_retiros,
                    $r->cantidad_inicial, $r->cantidad_retirada, $r->porcentaje_retirado,
                    $r->dias_desde_ingreso], $datos));
        }

        return view('reportes.retiros_lote', ['titulo' => 'Retiros por lote', 'datos' => $datos]);
    }

    /** Productos de control especial / SENASAG por vencimiento (mockup pág. 12). */
    public function controlEspecial(Request $request): View|StreamedResponse
    {
        $datos = Reporte::controlEspecial();
        if ($request->has('exportar')) {
            return $this->csv('control_especial.csv',
                ['Código', 'Producto', 'Categoría', 'Vencimiento', 'Nota de control', 'Stock'],
                array_map(fn ($r) => [$r->codigo, $r->nombre, $r->categoria,
                    $r->fecha_vencimiento ?: '—', $r->nota_control ?: '—', $r->stock_actual], $datos));
        }

        return view('reportes.control_especial', [
            'titulo' => 'Productos de control especial',
            'datos' => $datos,
        ]);
    }

    /** CSV con BOM UTF-8 y separador ; (abre directo en Excel en español). */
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
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
