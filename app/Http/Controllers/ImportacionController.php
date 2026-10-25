<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Importación masiva de productos desde CSV (CDU-04, HU-04, RF-03).
 * Inserta productos nuevos y actualiza los existentes por su código;
 * registra la bitácora en importaciones_csv. Solo administrador.
 */
class ImportacionController extends Controller
{
    private const COLUMNAS = [
        'codigo', 'nombre', 'categoria', 'proveedor', 'unidad',
        'precio_compra', 'precio_venta', 'stock_minimo',
        'control_especial', 'nota_control', 'fecha_vencimiento',
    ];

    public function formulario(): View
    {
        return view('importaciones.form', ['titulo' => 'Importar productos (CSV)']);
    }

    public function historial(): View
    {
        $items = DB::table('importaciones_csv as i')
            ->join('usuarios as u', 'u.id', '=', 'i.usuario_id')
            ->orderByDesc('i.fecha')
            ->get(['i.*', 'u.nombre as usuario'])
            ->all();

        return view('importaciones.historial', [
            'titulo' => 'Historial de importaciones',
            'items' => $items,
        ]);
    }

    /** Descarga la plantilla CSV con la estructura esperada. */
    public function plantilla(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::COLUMNAS, ';');
            fputcsv($out, ['P-001', 'Pez Guppy macho', 'Peces', 'Proveedor Ejemplo', 'unidad', '5.00', '12.00', '10', '0', '', ''], ';');
            fputcsv($out, ['A-001', 'Alimento en escamas 100g', 'Alimentos', '', 'frasco', '20.00', '35.00', '5', '0', '', ''], ';');
            fclose($out);
        }, 'plantilla_productos.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function importar(Request $request): RedirectResponse
    {
        $archivo = $request->file('archivo');
        if (! $archivo || ! $archivo->isValid()) {
            return redirect('/productos/importar')->with('error', 'Seleccione un archivo CSV válido.');
        }

        $nombreArchivo = $archivo->getClientOriginalName();
        $nombreSeguro = date('Ymd_His').'_'.preg_replace('/[^A-Za-z0-9_.-]/', '_', $nombreArchivo);

        // Guardar copia en el disco local (storage/app/private/importaciones)
        $rutaGuardada = $archivo->storeAs('importaciones', $nombreSeguro);
        $destino = Storage::path($rutaGuardada);

        $fh = fopen($destino, 'r');
        if (! $fh) {
            return redirect('/productos/importar')->with('error', 'No se pudo leer el archivo.');
        }

        // Detectar delimitador (; o ,) leyendo la primera línea
        $primera = fgets($fh);
        $delim = substr_count($primera, ';') >= substr_count($primera, ',') ? ';' : ',';
        rewind($fh);

        $cabecera = fgetcsv($fh, 0, $delim);
        if (! $cabecera) {
            fclose($fh);

            return redirect('/productos/importar')->with('error', 'El archivo está vacío o no tiene el formato esperado.');
        }
        $cabecera = array_map(fn ($c) => strtolower(trim($c, " \t\n\r\0\x0B\xEF\xBB\xBF")), $cabecera);
        if (! in_array('codigo', $cabecera) || ! in_array('nombre', $cabecera)) {
            fclose($fh);

            return redirect('/productos/importar')->with('error', 'El archivo no tiene el formato esperado: faltan las columnas "codigo" y "nombre". Descargue la plantilla.');
        }
        $idx = array_flip($cabecera);

        $insertadas = $actualizadas = $errores = 0;
        $detalleErrores = [];

        // Mapas auxiliares
        $cats = [];
        foreach (Categoria::listar() as $c) {
            $cats[mb_strtolower($c->nombre)] = $c->id;
        }
        $provs = [];
        foreach (Proveedor::listar() as $pr) {
            $provs[mb_strtolower($pr->nombre)] = $pr->id;
        }

        $fila = 1;
        while (($datos = fgetcsv($fh, 0, $delim)) !== false) {
            $fila++;
            if (count($datos) === 1 && trim($datos[0]) === '') {
                continue;
            }

            $get = fn (string $col) => isset($idx[$col]) ? trim((string) ($datos[$idx[$col]] ?? '')) : '';

            $codigo = $get('codigo');
            $nombre = $get('nombre');
            $catNom = mb_strtolower($get('categoria'));
            $provNom = mb_strtolower($get('proveedor'));

            if ($codigo === '' || $nombre === '' || ! isset($cats[$catNom])) {
                $errores++;
                $detalleErrores[] = "Fila $fila: código, nombre o categoría inválidos (categorías válidas: ".implode(', ', array_map('ucfirst', array_keys($cats))).').';

                continue;
            }

            $d = [
                'codigo' => $codigo,
                'nombre' => $nombre,
                'categoria_id' => $cats[$catNom],
                'proveedor_id' => $provNom !== '' && isset($provs[$provNom]) ? $provs[$provNom] : null,
                'unidad' => $get('unidad') ?: 'unidad',
                'precio_compra' => is_numeric($get('precio_compra')) ? (float) $get('precio_compra') : 0,
                'precio_venta' => is_numeric($get('precio_venta')) ? (float) $get('precio_venta') : 0,
                'stock_minimo' => is_numeric($get('stock_minimo')) ? (int) $get('stock_minimo') : 0,
                'control_especial' => in_array($get('control_especial'), ['1', 'si', 'sí', 'true'], true) ? 1 : 0,
                'nota_control' => $get('nota_control') ?: null,
                'fecha_vencimiento' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $get('fecha_vencimiento')) ? $get('fecha_vencimiento') : null,
            ];

            try {
                $existente = Producto::where('codigo', $codigo)->first();
                if ($existente) {
                    $existente->actualizarDatos($d);
                    $actualizadas++;
                } else {
                    Producto::crearProducto($d);
                    $insertadas++;
                }
            } catch (Throwable $e) {
                $errores++;
                $detalleErrores[] = "Fila $fila: ".$this->mensajeError($e);
            }
        }
        fclose($fh);

        // Bitácora de la importación (RF-03)
        DB::table('importaciones_csv')->insert([
            'usuario_id' => Auth::id(),
            'nombre_archivo' => $nombreArchivo,
            'filas_insertadas' => $insertadas,
            'filas_actualizadas' => $actualizadas,
            'filas_error' => $errores,
        ]);

        return redirect('/productos/importar')
            ->with('ok', "Importación terminada: $insertadas insertadas, $actualizadas actualizadas, $errores con error.")
            ->with('errores', array_slice($detalleErrores, 0, 5));
    }
}
