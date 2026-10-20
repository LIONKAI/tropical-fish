<?php

/**
 * ReporteController — Reportes operativos (CDU-12, HU-13, HU-14:
 * RF-02, RF-17, RF-18, RF-19, RNF-13). Todos exportables a CSV
 * e imprimibles. Solo administrador.
 */
class ReporteController extends Controller
{
    public function index(): void
    {
        $this->requiereAdmin();
        $this->render('reportes/index', ['titulo' => 'Reportes']);
    }

    public function masVendidos(): void
    {
        $this->requiereAdmin();
        $desde = $_GET['desde'] ?? null;
        $hasta = $_GET['hasta'] ?? null;
        $datos = (new Reporte())->masVendidos($desde, $hasta);

        if (($_GET['exportar'] ?? '') === 'csv') {
            $this->csv('productos_mas_vendidos',
                ['Codigo', 'Producto', 'Categoria', 'Unidades vendidas', 'Nro ventas', 'Monto total (Bs)'],
                array_map(fn($r) => [$r['codigo'], $r['nombre'], $r['categoria'], $r['unidades_vendidas'], $r['numero_ventas'], $r['monto_total']], $datos));
        }
        $this->render('reportes/mas_vendidos', [
            'titulo' => 'Productos más vendidos', 'datos' => $datos,
            'desde'  => $desde, 'hasta' => $hasta,
        ]);
    }

    public function stockCritico(): void
    {
        $this->requiereAdmin();
        $datos = (new Reporte())->stockCritico();
        if (($_GET['exportar'] ?? '') === 'csv') {
            $this->csv('stock_critico',
                ['Codigo', 'Producto', 'Categoria', 'Stock', 'Stock minimo', 'Proveedor', 'Telefono'],
                array_map(fn($r) => [$r['codigo'], $r['nombre'], $r['categoria'], $r['stock'], $r['stock_minimo'], $r['proveedor'], $r['telefono_proveedor']], $datos));
        }
        $this->render('reportes/stock_critico', ['titulo' => 'Stock crítico', 'datos' => $datos]);
    }

    public function historialVentas(): void
    {
        $this->requiereAdmin();
        $filtros = [
            'desde'      => $_GET['desde'] ?? '',
            'hasta'      => $_GET['hasta'] ?? '',
            'forma_pago' => $_GET['forma_pago'] ?? '',
            'canal'      => $_GET['canal'] ?? '',
        ];
        $datos = (new Reporte())->historialVentas($filtros);
        if (($_GET['exportar'] ?? '') === 'csv') {
            $this->csv('historial_ventas',
                ['Nro', 'Fecha', 'Usuario', 'Cliente', 'Forma de pago', 'Canal', 'Total (Bs)'],
                array_map(fn($r) => [$r['id'], $r['fecha'], $r['usuario'], $r['cliente'], $r['forma_pago'], $r['canal'], $r['total']], $datos));
        }
        $this->render('reportes/historial_ventas', [
            'titulo'  => 'Historial de ventas', 'datos' => $datos,
            'filtros' => $filtros,
            'total'   => array_sum(array_column($datos, 'total')),
        ]);
    }

    public function retirosLote(): void
    {
        $this->requiereAdmin();
        $datos = (new Reporte())->retirosPorLote();
        if (($_GET['exportar'] ?? '') === 'csv') {
            $this->csv('retiros_por_lote',
                ['Lote', 'Producto', 'Proveedor', 'Fecha recepcion', 'Cantidad inicial', 'Total retirado', '% retirado', 'Nro retiros'],
                array_map(fn($r) => [$r['codigo_lote'], $r['producto'], $r['proveedor'], $r['fecha_recepcion'], $r['cantidad_inicial'], $r['total_retirado'], $r['porcentaje_retirado'], $r['numero_retiros']], $datos));
        }
        $this->render('reportes/retiros_lote', ['titulo' => 'Unidades retiradas por lote', 'datos' => $datos]);
    }

    public function controlEspecial(): void
    {
        $this->requiereAdmin();
        $datos = (new Reporte())->controlEspecial();
        if (($_GET['exportar'] ?? '') === 'csv') {
            $this->csv('productos_control_especial',
                ['Codigo', 'Producto', 'Categoria', 'Stock', 'Nota de control', 'Vencimiento'],
                array_map(fn($r) => [$r['codigo'], $r['nombre'], $r['categoria'], $r['stock'], $r['nota_control'], $r['fecha_vencimiento']], $datos));
        }
        $this->render('reportes/control_especial', ['titulo' => 'Productos con control especial', 'datos' => $datos]);
    }

    /** Descarga un CSV con BOM UTF-8 para que Excel lo abra bien (RNF-13). */
    private function csv(string $nombre, array $cabecera, array $filas): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nombre . '_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $cabecera, ';');
        foreach ($filas as $f) {
            fputcsv($out, $f, ';');
        }
        fclose($out);
        exit;
    }
}
