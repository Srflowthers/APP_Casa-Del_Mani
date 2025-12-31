<?php

namespace App\Helpers;

class RutHelper
{
    /**
     * Limpia el RUT y devuelve solo números del cuerpo
     */
    public static function clean(string $rut): string
    {
        return preg_replace('/[^0-9]/', '', explode('-', $rut)[0]);
    }

    /**
     * Calcula el dígito verificador del RUT
     */
    public static function dv(string $rut): string
    {
        $rut = self::clean($rut);
        $suma = 0;
        $factor = 2;

        for ($i = strlen($rut) - 1; $i >= 0; $i--) {
            $suma += intval($rut[$i]) * $factor;
            $factor++;
            if ($factor > 7) $factor = 2;
        }

        $resto = 11 - ($suma % 11);
        if ($resto == 11) return '0';
        if ($resto == 10) return 'K';
        return (string)$resto;
    }

    /**
     * Formatea un RUT: agrega puntos y guion con DV
     */
    public static function format(string $rut): string
    {
        $rut = self::clean($rut);
        $dv = self::dv($rut);

        $rutInvertido = strrev($rut);
        $formateado = '';
        for ($i = 0; $i < strlen($rutInvertido); $i++) {
            if ($i > 0 && $i % 3 == 0) $formateado .= '.';
            $formateado .= $rutInvertido[$i];
        }

        return strrev($formateado) . '-' . $dv;
    }

    /**
     * Valida un RUT completo con DV
     */
    public static function isValid(string $rut): bool
    {
        $rut = strtoupper(trim($rut));
        if (strpos($rut, '-') === false) return false;

        [$cuerpo, $dvIngresado] = explode('-', $rut);
        $dvCalculado = self::dv($cuerpo);

        return $dvCalculado === $dvIngresado;
    }
}
