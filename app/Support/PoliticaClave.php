<?php

namespace App\Support;

/**
 * Política de contraseñas del sistema (HU-02, RNF de seguridad).
 * Las mismas reglas se validan en el navegador (public/js/app.js)
 * para avisar en tiempo real, y aquí en el servidor como control final.
 */
class PoliticaClave
{
    public const MIN = 8;

    public const MAX = 64;

    /** Contraseñas demasiado obvias que se rechazan aunque cumplan el formato. */
    private const COMUNES = [
        'password', 'contraseña', 'contrasena', 'qwerty', '12345678', '123456789',
        'tropicalfish', 'tropical', 'acuario', 'admin', 'administrador', 'vendedor',
    ];

    /** Lista de reglas (clave => descripción) que se muestran en el formulario. */
    public static function reglas(): array
    {
        return [
            'largo' => 'Entre '.self::MIN.' y '.self::MAX.' caracteres',
            'mayuscula' => 'Al menos una letra mayúscula (A-Z)',
            'minuscula' => 'Al menos una letra minúscula (a-z)',
            'numero' => 'Al menos un número (0-9)',
            'simbolo' => 'Al menos un símbolo (ej. ! @ # $ % * . -)',
            'espacios' => 'Sin espacios',
            'usuario' => 'No contiene el nombre de usuario',
        ];
    }

    /**
     * Devuelve las reglas que NO se cumplen (vacío = contraseña válida).
     *
     * @return array<string,string>
     */
    public static function incumplidas(string $clave, ?string $usuario = null): array
    {
        $reglas = self::reglas();
        $fallas = [];
        $largo = mb_strlen($clave);

        if ($largo < self::MIN || $largo > self::MAX) {
            $fallas['largo'] = $reglas['largo'];
        }
        if (! preg_match('/\p{Lu}/u', $clave)) {
            $fallas['mayuscula'] = $reglas['mayuscula'];
        }
        if (! preg_match('/\p{Ll}/u', $clave)) {
            $fallas['minuscula'] = $reglas['minuscula'];
        }
        if (! preg_match('/\d/', $clave)) {
            $fallas['numero'] = $reglas['numero'];
        }
        if (! preg_match('/[^\p{L}\d\s]/u', $clave)) {
            $fallas['simbolo'] = $reglas['simbolo'];
        }
        if (preg_match('/\s/u', $clave)) {
            $fallas['espacios'] = $reglas['espacios'];
        }
        $usuario = mb_strtolower(trim((string) $usuario));
        if ($usuario !== '' && mb_strlen($usuario) >= 3 && str_contains(mb_strtolower($clave), $usuario)) {
            $fallas['usuario'] = $reglas['usuario'];
        }

        return $fallas;
    }

    /** Mensaje único para mostrar debajo del campo de contraseña. */
    public static function mensaje(string $clave, ?string $usuario = null): ?string
    {
        $fallas = self::incumplidas($clave, $usuario);
        if ($fallas) {
            return 'La contraseña no cumple: '.mb_strtolower(implode('; ', $fallas)).'.';
        }
        $base = mb_strtolower(preg_replace('/[^\p{L}]/u', '', $clave));
        foreach (self::COMUNES as $comun) {
            if ($base === $comun || str_contains(mb_strtolower($clave), $comun)) {
                return 'La contraseña es demasiado fácil de adivinar (contiene «'.$comun.'»). Elija otra.';
            }
        }

        return null;
    }

    /** Genera una contraseña temporal que cumple la política (restablecer clave). */
    public static function temporal(): string
    {
        $may = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $min = 'abcdefghijkmnpqrstuvwxyz';
        $num = '23456789';
        $sim = '!@#$%*-';
        $todos = $may.$min.$num;
        $c = [
            $may[random_int(0, strlen($may) - 1)],
            $min[random_int(0, strlen($min) - 1)],
            $num[random_int(0, strlen($num) - 1)],
            $sim[random_int(0, strlen($sim) - 1)],
        ];
        for ($i = 0; $i < 6; $i++) {
            $c[] = $todos[random_int(0, strlen($todos) - 1)];
        }
        // Mezcla criptográficamente segura
        for ($i = count($c) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$c[$i], $c[$j]] = [$c[$j], $c[$i]];
        }

        return implode('', $c);
    }
}
