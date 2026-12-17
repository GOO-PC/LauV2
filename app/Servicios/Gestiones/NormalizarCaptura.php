<?php

namespace App\Servicios\Gestiones;

use Illuminate\Support\Str;

class NormalizarCaptura
{
    public static function texto(string $texto): string
    {
        return mb_strtoupper(trim($texto), 'UTF-8');
    }

    public static function calle(string $texto): string
    {
        return Str::squish(self::texto($texto));
    }

    public static function identidadCalle(string $texto): string
    {
        // Mantener Ñ distinta de N, igual que en la homologación del catálogo V2.
        return strtr(self::calle($texto), ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U']);
    }

    public static function datos(array $datos): array
    {
        $campos = ['Nombre', 'ApellidoP', 'ApellidoM', 'Correo', 'Descripcion', 'FSUAC', 'FCESAC'];
        foreach (['gestion', 'solicitante'] as $rol) {
            foreach (['calle_texto', 'direccion_foranea', 'numero_exterior', 'numero_interior'] as $campo) {
                $campos[] = $campo.'_'.$rol;
            }
        }

        foreach ($campos as $campo) {
            if (isset($datos[$campo]) && is_string($datos[$campo])) {
                $valor = str_starts_with($campo, 'calle_texto_') || str_starts_with($campo, 'direccion_foranea_')
                    ? self::calle($datos[$campo]) : self::texto($datos[$campo]);
                $datos[$campo] = $valor === '' ? null : $valor;
            }
        }

        return $datos;
    }
}
