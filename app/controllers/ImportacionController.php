<?php

/**
 * ImportacionController — Importación masiva de productos desde CSV
 * (CDU-04, HU-04, RF-03). Inserta productos nuevos y actualiza
 * los existentes por su código; registra la bitácora en importaciones_csv.
 */
class ImportacionController extends Controller
{
    private const COLUMNAS = [
        'codigo', 'nombre', 'categoria', 'proveedor', 'unidad',
        'precio_compra', 'precio_venta', 'stock_minimo',
        'control_especial', 'nota_control', 'fecha_vencimiento',
    ];

    public function formulario(): void
    {
        $this->requiereAdmin();
        $this->render('importaciones/form', ['titulo' => 'Importar productos (CSV)']);
    }

    public function historial(): void
    {
        $this->requiereAdmin();
        $items = Conexion::get()->query(
            "SELECT i.*, u.nombre AS usuario
               FROM importaciones_csv i JOIN usuarios u ON u.id = i.usuario_id
              ORDER BY i.fecha DESC"
        )->fetchAll();
        $this->render('importaciones/historial', [
            'titulo' => 'Historial de importaciones',
            'items'  => $items,
        ]);
    }

    /** Descarga la plantilla CSV con la estructura esperada. */
    public function plantilla(): void
    {
        $this->requiereAdmin();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="plantilla_productos.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, self::COLUMNAS, ';');
        fputcsv($out, ['P-001', 'Pez Guppy macho', 'Peces', 'Proveedor Ejemplo', 'unidad', '5.00', '12.00', '10', '0', '', ''], ';');
        fputcsv($out, ['A-001', 'Alimento en escamas 100g', 'Alimentos', '', 'frasco', '20.00', '35.00', '5', '0', '', ''], ';');
        fclose($out);
        exit;
    }

    public function importar(): void
    {
        $this->requiereAdmin();

        if (empty($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', 'Seleccione un archivo CSV válido.');
            $this->redirigir('productos/importar');
        }

        $tmp = $_FILES['archivo']['tmp_name'];
        $nombreArchivo = basename($_FILES['archivo']['name']);

        // Guardar copia en storage/importaciones
        $destino = STORAGE_PATH . '/importaciones/' . date('Ymd_His') . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $nombreArchivo);
        move_uploaded_file($tmp, $destino);

        $fh = fopen($destino, 'r');
        if (!$fh) {
            Session::flash('error', 'No se pudo leer el archivo.');
            $this->redirigir('productos/importar');
        }

        // Detectar delimitador (; o ,) leyendo la primera línea
        $primera = fgets($fh);
        $delim = substr_count($primera, ';') >= substr_count($primera, ',') ? ';' : ',';
        rewind($fh);

        $cabecera = fgetcsv($fh, 0, $delim);
        if (!$cabecera) {
            fclose($fh);
            Session::flash('error', 'El archivo está vacío o no tiene el formato esperado.');
            $this->redirigir('productos/importar');
        }
        $cabecera = array_map(fn($c) => strtolower(trim($c, " \t\n\r\0\x0B\xEF\xBB\xBF")), $cabecera);
        if (!in_array('codigo', $cabecera) || !in_array('nombre', $cabecera)) {
            fclose($fh);
            Session::flash('error', 'El archivo no tiene el formato esperado: faltan las columnas "codigo" y "nombre". Descargue la plantilla.');
            $this->redirigir('productos/importar');
        }
        $idx = array_flip($cabecera);

        $pdo = Conexion::get();
        $insertadas = $actualizadas = $errores = 0;
        $detalleErrores = [];

        // Mapas auxiliares
        $cats = [];
        foreach ((new Categoria())->listar() as $c) {
            $cats[mb_strtolower($c['nombre'])] = $c['id'];
        }
        $provs = [];
        foreach ((new Proveedor())->listar() as $pr) {
            $provs[mb_strtolower($pr['nombre'])] = $pr['id'];
        }

        $fila = 1;
        while (($datos = fgetcsv($fh, 0, $delim)) !== false) {
            $fila++;
            if (count($datos) === 1 && trim($datos[0]) === '') continue;

            $get = fn(string $col) => isset($idx[$col]) ? trim((string) ($datos[$idx[$col]] ?? '')) : '';

            $codigo  = $get('codigo');
            $nombre  = $get('nombre');
            $catNom  = mb_strtolower($get('categoria'));
            $provNom = mb_strtolower($get('proveedor'));

            if ($codigo === '' || $nombre === '' || !isset($cats[$catNom])) {
                $errores++;
                $detalleErrores[] = "Fila $fila: código, nombre o categoría inválidos (categorías válidas: " . implode(', ', array_map('ucfirst', array_keys($cats))) . ").";
                continue;
            }

            $d = [
                'codigo'            => $codigo,
                'nombre'            => $nombre,
                'categoria_id'      => $cats[$catNom],
                'proveedor_id'      => $provNom !== '' && isset($provs[$provNom]) ? $provs[$provNom] : null,
                'unidad'            => $get('unidad') ?: 'unidad',
                'precio_compra'     => is_numeric($get('precio_compra')) ? (float) $get('precio_compra') : 0,
                'precio_venta'      => is_numeric($get('precio_venta')) ? (float) $get('precio_venta') : 0,
                'stock_minimo'      => is_numeric($get('stock_minimo')) ? (int) $get('stock_minimo') : 0,
                'control_especial'  => in_array($get('control_especial'), ['1', 'si', 'sí', 'true'], true) ? 1 : 0,
                'nota_control'      => $get('nota_control') ?: null,
                'fecha_vencimiento' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $get('fecha_vencimiento')) ? $get('fecha_vencimiento') : null,
            ];

            try {
                $m = new Producto();
                $existe = $pdo->prepare("SELECT id FROM productos WHERE codigo = :c");
                $existe->execute([':c' => $codigo]);
                $idExistente = $existe->fetchColumn();
                if ($idExistente) {
                    $m->actualizar((int) $idExistente, $d);
                    $actualizadas++;
                } else {
                    $m->crear($d);
                    $insertadas++;
                }
            } catch (Throwable $e) {
                $errores++;
                $detalleErrores[] = "Fila $fila: " . $this->mensajeError($e);
            }
        }
        fclose($fh);

        // Bitácora de la importación (RF-03)
        $pdo->prepare(
            "INSERT INTO importaciones_csv
                (usuario_id, nombre_archivo, filas_insertadas, filas_actualizadas, filas_error)
             VALUES (:u, :a, :i, :ac, :e)"
        )->execute([
            ':u'  => Session::usuario()['id'],
            ':a'  => $nombreArchivo,
            ':i'  => $insertadas,
            ':ac' => $actualizadas,
            ':e'  => $errores,
        ]);

        Session::flash('ok', "Importación terminada: $insertadas insertadas, $actualizadas actualizadas, $errores con error.");
        foreach (array_slice($detalleErrores, 0, 5) as $err) {
            Session::flash('error', $err);
        }
        $this->redirigir('productos/importar');
    }
}
