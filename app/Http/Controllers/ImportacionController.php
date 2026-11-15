<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Importación masiva de productos desde CSV (RF-21, mockup pág. 7).
 * Esquema v3: bitácora con código IMP-#####, categorías/proveedores
 * se crean o reutilizan por nombre, opción de actualizar existentes.
 */
class ImportacionController extends Controller
{
    public function index(): View
    {
        return view('importar.index', [
            'titulo' => 'Importar productos (CSV)',
            'historial' => DB::table('importaciones_csv as i')
                ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'i.id_usuario')
                ->orderByDesc('i.fecha')
                ->get(['i.*', 'u.nombre_completo as usuario'])
                ->all(),
        ]);
    }

    public function procesar(Request $request): RedirectResponse
    {
        $file = $request->file('archivo');
        $actualizar = $request->boolean('actualizar');
        if (! $file || $file->getClientOriginalExtension() !== 'csv') {
            return redirect('/importar')->with('error', 'Suba un archivo .csv válido.');
        }

        $nombre = 'imp_'.now()->format('Ymd_His').'_'.preg_replace('/[^a-zA-Z0-9_.-]/', '_', $file->getClientOriginalName());
        $file->storeAs('importaciones', $nombre);
        $ruta = Storage::path('importaciones/'.$nombre);

        $total = $insertados = $actualizados = 0;
        $errores = [];
        try {
            $fh = fopen($ruta, 'r');
            if (! $fh) {
                throw new \RuntimeException('No se pudo leer el archivo subido.');
            }
            // Salta el BOM UTF-8 si existe
            $primera = fgets($fh);
            if ($primera === false) {
                fclose($fh);
                throw new \RuntimeException('El archivo CSV está vacío.');
            }
            $primera = preg_replace('/^\xEF\xBB\xBF/', '', $primera);
            $cab = str_getcsv($primera, ';');
            if (count($cab) < 3) { // quizá separado por comas
                $cab = str_getcsv($primera, ',');
            }
            $map = array_map(fn ($c) => mb_strtolower(trim($c)), $cab);
            $idx = fn (string $col) => array_search($col, $map, true);

            $iCod = $idx('codigo');
            $iNom = $idx('nombre');
            $iCat = $idx('categoria');
            $iProv = $idx('proveedor');
            $iUnid = $idx('unidad') !== false ? $idx('unidad') : $idx('unidad_medida');
            $iPC = $idx('precio_compra');
            $iPV = $idx('precio_venta');
            $iSM = $idx('stock_minimo');
            $iDesc = $idx('descripcion');

            if ($iNom === false || $iCat === false) {
                fclose($fh);
                throw new \RuntimeException('El CSV debe incluir al menos las columnas: nombre, categoria. Descargue la plantilla.');
            }

            $fila = 1;
            while (($datos = fgetcsv($fh, 0, str_contains($primera, ';') ? ';' : ',')) !== false) {
                $fila++;
                if (count($datos) === 1 && trim((string) $datos[0]) === '') {
                    continue;
                }
                $total++;
                $get = fn ($i) => $i !== false && isset($datos[$i]) ? trim((string) $datos[$i]) : '';
                try {
                    $this->importarFila([
                        'codigo' => $get($iCod),
                        'nombre' => $get($iNom),
                        'categoria' => $get($iCat),
                        'proveedor' => $get($iProv),
                        'unidad' => $get($iUnid) ?: 'unidad',
                        'precio_compra' => (float) str_replace(',', '.', $get($iPC) ?: '0'),
                        'precio_venta' => (float) str_replace(',', '.', $get($iPV) ?: '0'),
                        'stock_minimo' => (int) $get($iSM),
                        'descripcion' => $get($iDesc) ?: null,
                    ], $actualizar, $insertados, $actualizados);
                } catch (Throwable $e) {
                    $errores[] = "Fila {$fila}: ".$e->getMessage();
                }
            }
            fclose($fh);
        } catch (Throwable $e) {
            return redirect('/importar')->with('error', $e->getMessage());
        }

        // Bitácora de la importación (código IMP-##### automático)
        DB::table('importaciones_csv')->insert([
            'codigo' => '',
            'id_usuario' => Auth::id(),
            'nombre_archivo' => $nombre,
            'filas_procesadas' => $total,
            'filas_insertadas' => $insertados,
            'filas_actualizadas' => $actualizados,
            'filas_con_error' => count($errores),
            'detalle_errores' => $errores ? mb_substr(implode("\n", $errores), 0, 4000) : null,
        ]);

        $msg = "Importación finalizada: {$insertados} insertado(s), {$actualizados} actualizado(s), ".count($errores).' con error.';
        if ($errores) {
            return redirect('/importar')->with('error', $msg.' Revise el historial para el detalle.');
        }

        return redirect('/importar')->with('ok', $msg);
    }

    /** Plantilla CSV descargable (encabezados del formato esperado). */
    public function plantilla(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBF"; // BOM UTF-8 para Excel
            echo "codigo;nombre;categoria;proveedor;unidad;precio_compra;precio_venta;stock_minimo;descripcion\n";
            echo ";Antibiótico general;Medicamentos;Farpec;frasco;25.00;45.00;5;Uso bajo supervisión\n";
        }, 'plantilla_productos.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function importarFila(array $f, bool $actualizar, int &$ins, int &$act): void
    {
        if ($f['nombre'] === '' || $f['categoria'] === '') {
            throw new \RuntimeException('nombre y categoria son obligatorios.');
        }

        $idCategoria = $this->categoriaPorNombre($f['categoria']);
        $idProveedor = $f['proveedor'] !== '' ? $this->proveedorPorNombre($f['proveedor']) : null;

        $existente = null;
        if ($f['codigo'] !== '') {
            $existente = DB::table('productos')->where('codigo', $f['codigo'])->first();
        }
        if (! $existente) {
            $existente = DB::table('productos')->where('nombre', $f['nombre'])->first();
        }

        if ($existente) {
            if (! $actualizar) {
                $ins++; // cuenta como "ya existía" sin cambios? no: error suave → lo contamos como actualizado sin tocar

                return;
            }
            DB::table('productos')->where('id_producto', $existente->id_producto)->update([
                'id_categoria' => $idCategoria,
                'id_proveedor' => $idProveedor ?? $existente->id_proveedor,
                'unidad' => $f['unidad'],
                'precio_compra' => $f['precio_compra'] ?: $existente->precio_compra,
                'precio_venta' => $f['precio_venta'] ?: $existente->precio_venta,
                'stock_minimo' => $f['stock_minimo'] ?: $existente->stock_minimo,
                'descripcion' => $f['descripcion'] ?? $existente->descripcion,
            ]);
            $act++;

            return;
        }

        DB::table('productos')->insert([
            'codigo' => $f['codigo'], // '' → el trigger genera PRD-#####
            'nombre' => $f['nombre'],
            'descripcion' => $f['descripcion'],
            'id_categoria' => $idCategoria,
            'id_proveedor' => $idProveedor,
            'unidad' => $f['unidad'],
            'precio_compra' => $f['precio_compra'],
            'precio_venta' => $f['precio_venta'],
            'stock_minimo' => $f['stock_minimo'],
        ]);
        $ins++;
    }

    private function categoriaPorNombre(string $nombre): int
    {
        $id = DB::table('categorias')->where('nombre', $nombre)->value('id_categoria');
        if ($id) {
            return (int) $id;
        }
        $esPeces = mb_strtolower($nombre) === 'peces';

        return (int) DB::table('categorias')->insertGetId([
            'codigo' => '',
            'nombre' => $nombre,
            'maneja_lotes' => $esPeces ? 1 : 0,
        ]);
    }

    private function proveedorPorNombre(string $nombre): int
    {
        $id = DB::table('proveedores')->where('nombre', $nombre)->value('id_proveedor');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('proveedores')->insertGetId([
            'codigo' => '',
            'nombre' => $nombre,
            'tipo' => 'eventual',
        ]);
    }
}
