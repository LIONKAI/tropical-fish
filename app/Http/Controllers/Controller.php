<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Teléfono boliviano: 7 u 8 dígitos, opcionalmente con +591. */
    protected const PATRON_TELEFONO = '/^(\+591)?[2-7]\d{6,7}$/';

    /** CI/NIT: solo dígitos (5 a 15) con complemento opcional (ej. 1234567-1A). */
    protected const PATRON_CI = '/^\d{5,15}(-[0-9A-Z]{1,2})?$/';

    /** Nombres de personas: solo letras, al menos nombre y apellido. */
    protected const PATRON_NOMBRE_PERSONA = "/^\p{L}+(?:[ '.-]\p{L}+)+$/u";

    /** Nombres libres (clientes, empresas, productos): letras, números y signos comunes. */
    protected const PATRON_TEXTO_NOMBRE = "/^[\p{L}\p{N}][\p{L}\p{N} .,'&()\/#°+-]*$/u";

    /**
     * Normaliza la petición antes de validar ("resistencia a espacios"):
     * recorta y colapsa espacios dobles en los textos indicados, quita
     * espacios/guiones de los teléfonos y pasa a mayúsculas los CI/NIT.
     */
    protected function normalizar(\Illuminate\Http\Request $request, array $textos = [], array $telefonos = [], array $documentos = []): void
    {
        $cambios = [];
        foreach ($textos as $campo) {
            if (is_string($v = $request->input($campo))) {
                $cambios[$campo] = trim(preg_replace('/\s+/u', ' ', $v));
            }
        }
        foreach ($telefonos as $campo) {
            if (is_string($v = $request->input($campo))) {
                $cambios[$campo] = preg_replace('/[\s\-()]/', '', $v);
            }
        }
        foreach ($documentos as $campo) {
            if (is_string($v = $request->input($campo))) {
                $cambios[$campo] = strtoupper(str_replace(' ', '', $v));
            }
        }
        foreach ($cambios as $k => $v) {
            $cambios[$k] = $v === '' ? null : $v;
        }
        $request->merge($cambios);
    }
}
