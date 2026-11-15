<?php

namespace App\Http\Controllers;

use Throwable;

abstract class Controller
{
    /** Convierte el mensaje de un error de BD a texto claro en español (RNF-04). */
    protected function mensajeError(Throwable $e): string
    {
        $msg = $e->getMessage();
        // Los SIGNAL de los triggers ya vienen en español claro
        if (preg_match('/SQLSTATE\[45000\].*?:\s*\d+\s*(.+)$/s', $msg, $m)) {
            // Laravel adjunta "(Connection: ...)" o "(SQL: ...)" al final del mensaje
            return trim(preg_split('/\s*\((?:Connection|SQL):/', $m[1])[0]);
        }
        if (str_contains($msg, 'Duplicate entry')) {
            return 'Ya existe un registro con ese dato único (por ejemplo, el código o el nombre de usuario).';
        }
        if (str_contains($msg, 'foreign key constraint fails')) {
            // 1452: referencia a un registro inexistente; 1451: hay dependientes
            if (str_contains($msg, '1452')) {
                return 'Uno de los datos seleccionados ya no existe. Vuelva a cargar la página e intente de nuevo.';
            }

            return 'No se puede eliminar porque otros registros dependen de este dato.';
        }

        return 'Ocurrió un error al procesar la operación. Intente de nuevo.';
    }
}
