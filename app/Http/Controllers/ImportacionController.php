<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\ImportacionCsv;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportacionController extends Controller
{
    public function index()
    {
        return view('importaciones.index', [
            'importaciones' => ImportacionCsv::with('usuario')->latest()->take(15)->get(),
        ]);
    }

    public function plantilla()
    {
        $contenido = "codigo,nombre,categoria,proveedor,precio_venta,stock_minimo\n"
            . "ALI-011,Alimento Sera 50g,Alimentos,PRV-0002,38.00,5\n";

        return response($contenido, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plantilla_productos.csv"',
        ]);
    }

    public function importar(Request $request)
    {
        $request->validate([
            'archivo' => ['required', 'file', 'max:2048', function ($attr, $archivo, $fail) {
                if (mb_strtolower($archivo->getClientOriginalExtension()) !== 'csv') {
                    $fail('El archivo debe ser .csv (en Excel: Archivo → Guardar como → CSV). Usa la plantilla de 6 columnas.');
                }
            }],
        ], [
            'archivo.required' => 'Selecciona un archivo .csv.',
            'archivo.max' => 'El archivo no puede pesar más de 2 MB.',
            'archivo.uploaded' => 'No se pudo subir el archivo. Inténtalo de nuevo.',
        ]);

        $actualizar = $request->boolean('actualizar');
        $archivo = $request->file('archivo');
        $insertadas = $actualizadas = $conError = 0;
        $errores = [];

        $contenido = (string) file_get_contents($archivo->getRealPath());
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido); // BOM UTF-8
        // HU-04: Excel en Windows guarda "CSV (delimitado por comas)" en ANSI
        // (Windows-1252), no en UTF-8: se convierte para no perder tildes ni ñ.
        if (! mb_check_encoding($contenido, 'UTF-8')) {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
        }
        $lineas = preg_split('/\r\n|\r|\n/', $contenido);

        // Admite CSV con coma o con punto y coma (Excel en español)
        $separador = isset($lineas[0]) && substr_count($lineas[0], ';') > substr_count($lineas[0], ',') ? ';' : ',';
        $filas = array_map(fn ($l) => str_getcsv($l, $separador, '"', ''), $lineas);

        // Saltar encabezado si la primera celda es "codigo"
        if (isset($filas[0][0]) && Str::lower(trim($filas[0][0])) === 'codigo') {
            array_shift($filas);
        }

        $proveedores = Proveedor::pluck('id', 'codigo')->mapWithKeys(fn ($id, $c) => [Str::upper($c) => $id]);
        $categorias = Categoria::pluck('id', 'nombre')->mapWithKeys(fn ($id, $n) => [Str::lower($n) => $id]);

        foreach ($filas as $i => $fila) {
            $nroFila = $i + 2; // +2 por encabezado y base 0

            if (count(array_filter($fila, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $problemas = [];
            if (count($fila) < 6) {
                $conError++;
                $errores[] = "Fila {$nroFila}: se esperaban 6 columnas (codigo, nombre, categoria, proveedor, precio_venta, stock_minimo) y llegaron ".count($fila).'.';
                continue;
            }

            [$codigo, $nombre, $categoria, $proveedor, $precio, $minimo] = array_map(fn ($v) => trim(preg_replace('/\s+/u', ' ', (string) $v)), array_slice($fila, 0, 6));
            $codigo = Str::upper(str_replace(' ', '', $codigo));
            $proveedor = Str::upper($proveedor);
            $precio = str_replace(',', '.', $precio);

            if ($codigo === '') {
                $problemas[] = 'falta el código';
            } elseif (! preg_match('/^[A-Z0-9][A-Z0-9-]*$/', $codigo) || strlen($codigo) > 15) {
                $problemas[] = "código «{$codigo}» no válido (letras, números y guiones; máx. 15)";
            }
            if ($nombre === '') {
                $problemas[] = 'falta el nombre';
            } elseif (mb_strlen($nombre) > 150) {
                $problemas[] = 'el nombre tiene más de 150 caracteres';
            }
            if (! preg_match('/^\d+(\.\d{1,2})?$/', $precio)) {
                $problemas[] = "precio_venta «{$precio}» no es un número válido (ej. 38.50, sin signos ni letras)";
            }
            if (! preg_match('/^\d+$/', $minimo)) {
                $problemas[] = "stock_minimo «{$minimo}» debe ser un número entero no negativo";
            }
            if (! isset($proveedores[$proveedor])) {
                $problemas[] = "el proveedor «{$proveedor}» no existe (usa su código, ej. PRV-0002)";
            }
            if (! isset($categorias[Str::lower($categoria)])) {
                $problemas[] = "la categoría «{$categoria}» no existe";
            }
            if ($problemas) {
                $conError++;
                $errores[] = "Fila {$nroFila}: ".implode('; ', $problemas).'.';
                continue;
            }

            try {
                $existente = Producto::where('codigo', $codigo)->first();
                $datos = [
                    'nombre' => $nombre,
                    'categoria_id' => $categorias[Str::lower($categoria)],
                    'proveedor_id' => $proveedores[$proveedor],
                    'precio_venta' => $precio,
                    'stock_minimo' => (int) $minimo,
                ];
                if ($existente) {
                    if (! $actualizar) {
                        $conError++;
                        $errores[] = "Fila {$nroFila}: el producto «{$codigo}» ya existe (marca «Actualizar productos existentes» para modificarlo).";
                        continue;
                    }
                    $existente->update($datos);
                    $actualizadas++;
                } else {
                    Producto::create($datos + [
                        'codigo' => $codigo,
                        'stock_actual' => 0,
                        'estado' => 'activo',
                    ]);
                    $insertadas++;
                }
            } catch (\Throwable $e) {
                // Una fila con problema no detiene ni deshace el resto de la importación
                $conError++;
                $errores[] = "Fila {$nroFila}: no se pudo guardar (revisa que los datos no excedan el tamaño permitido).";
            }
        }

        ImportacionCsv::create([
            'archivo' => mb_substr($archivo->getClientOriginalName(), 0, 200),
            'usuario_id' => auth()->id(),
            'insertadas' => $insertadas,
            'actualizadas' => $actualizadas,
            'con_error' => $conError,
            'detalle_errores' => $errores ? implode("\n", $errores) : null,
        ]);

        $mensaje = "Importación terminada: {$insertadas} insertadas, {$actualizadas} actualizadas, {$conError} con error (no importadas).";

        return redirect()->route('importaciones.index')
            ->with($conError ? 'error' : 'exito', $mensaje)
            ->with('errores_importacion', $errores);
    }
}
