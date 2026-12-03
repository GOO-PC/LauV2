<?php

namespace App\Servicios\Gestiones;

class PoliticaArchivoAnual
{
    /** Se conservan en operación el año actual y el inmediatamente anterior. */
    public static function esArchivable(int $anio, int $anioActual): bool
    {
        return $anio >= 1000 && $anio <= $anioActual - 2;
    }

    public static function tabla(int $anio): string
    {
        if ($anio < 1000 || $anio > 9999) {
            throw new \InvalidArgumentException('Año inválido.');
        }
        return 'gestiones'.$anio;
    }
}
