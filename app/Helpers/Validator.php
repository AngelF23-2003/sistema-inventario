<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Validación de datos de formularios.
 *
 * Reglas (separadas por |):
 *   requerido, texto, email, entero, numero, min:N, max:N, en:a,b,c, regex:/patron/
 *   - min/max: longitud para textos; valor para entero y numero.
 *
 * Ejemplo:
 *   $errores = Validator::validar($datos, ['nombre' => 'requerido|max:80', 'costo' => 'numero|min:0']);
 */
final class Validator
{
    /** @return array<string, string> Campo => mensaje del primer error. */
    public static function validar(array $datos, array $reglas): array
    {
        $errores = [];
        foreach ($reglas as $campo => $definicion) {
            $valor = $datos[$campo] ?? null;
            $texto = is_scalar($valor) ? trim((string) $valor) : '';
            $listaReglas = explode('|', $definicion);
            $esNumerico = in_array('entero', $listaReglas, true) || in_array('numero', $listaReglas, true);

            foreach ($listaReglas as $regla) {
                [$nombre, $parametro] = array_pad(explode(':', $regla, 2), 2, null);

                if ($nombre !== 'requerido' && $texto === '') {
                    continue; // las demás reglas solo aplican si hay valor
                }

                $error = match ($nombre) {
                    'requerido' => $texto === '' ? 'Este campo es obligatorio.' : null,
                    'texto' => null,
                    'email' => filter_var($texto, FILTER_VALIDATE_EMAIL) ? null : 'Escribe un correo válido.',
                    'entero' => filter_var($texto, FILTER_VALIDATE_INT) !== false ? null : 'Debe ser un número entero.',
                    'numero' => is_numeric($texto) ? null : 'Debe ser un número.',
                    'min' => $esNumerico
                        ? (is_numeric($texto) && (float) $texto < (float) $parametro ? "Debe ser mayor o igual a {$parametro}." : null)
                        : (mb_strlen($texto) < (int) $parametro ? "Debe tener al menos {$parametro} caracteres." : null),
                    'max' => $esNumerico
                        ? (is_numeric($texto) && (float) $texto > (float) $parametro ? "Debe ser menor o igual a {$parametro}." : null)
                        : (mb_strlen($texto) > (int) $parametro ? "Máximo {$parametro} caracteres." : null),
                    'en' => in_array($texto, explode(',', (string) $parametro), true) ? null : 'Selecciona una opción válida.',
                    'regex' => preg_match((string) $parametro, $texto) ? null : 'El formato no es válido.',
                    default => throw new \LogicException("Regla de validación desconocida: {$nombre}"),
                };

                if ($error !== null) {
                    $errores[$campo] = $error;
                    break;
                }
            }
        }
        return $errores;
    }
}
