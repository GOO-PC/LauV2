<?php

namespace App\Servicios\Gestiones;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DomiciliosGestiones
{
    /** Se llama dentro de la transacción y el bloqueo global de folios. */
    public function obtener(array $datos, string $rol, int $folio): ?int
    {
        $colonia = isset($datos['id_colonia_'.$rol]) ? (int) $datos['id_colonia_'.$rol] : null;
        if (!$colonia) { return null; }
        $calle = isset($datos['id_calle_'.$rol]) ? (int) $datos['id_calle_'.$rol] : null;
        $codigo = $datos['codigo_postal_'.$rol] ?? null;
        $exterior = $datos['numero_exterior_'.$rol] ?? null;
        $interior = $datos['numero_interior_'.$rol] ?? null;
        $texto = $datos['calle_texto_'.$rol] ?? null;
        if (!DB::table('colonias')->where('id_colonia',$colonia)->where('activo',1)->exists()) {
            throw ValidationException::withMessages(['id_colonia_'.$rol=>'La colonia no está disponible.']);
        }
        if ($calle !== null && !DB::table('calles_colonias as cc')->join('calles as c','c.id_calle','=','cc.id_calle')
                ->where('cc.id_colonia',$colonia)->where('cc.id_calle',$calle)->where('c.activo',1)->exists()) {
            throw ValidationException::withMessages(['id_calle_'.$rol=>'La calle no pertenece al catálogo de la colonia.']);
        }
        if (($calle === null && !$texto) || ($calle !== null && $texto)) {
            throw ValidationException::withMessages(['id_calle_'.$rol=>'Selecciona una calle o escribe una dirección no catalogada, no ambas.']);
        }
        if ($codigo !== null && !DB::table('colonias_codigos_postales')->where('id_colonia',$colonia)->where('codigo_postal',$codigo)->exists()) {
            throw ValidationException::withMessages(['codigo_postal_'.$rol=>'El código postal no corresponde a la colonia.']);
        }
        $clave = [$calle,$colonia,$codigo,$exterior,$interior,$texto];
        // No fusionar domicilios incompletos ni direcciones libres sin identidad comprobada.
        if (!$calle || !$exterior || !preg_match('/^[0-9]/',trim($exterior)) || $texto) { $clave[] = ['nueva',$folio,$rol]; }
        $huella = hash('sha256', json_encode($clave, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
        $existente = DB::table('domicilios')->where('huella',$huella)->value('id_domicilio');
        if ($existente !== null) { return (int) $existente; }
        return (int) DB::table('domicilios')->insertGetId([
            'id_calle'=>$calle,'id_colonia'=>$colonia,'codigo_postal'=>$codigo,'numero_exterior'=>$exterior,
            'numero_interior'=>$interior,'calle_texto'=>$texto,'huella'=>$huella,
        ], 'id_domicilio');
    }

    public function consultar(?int $id): ?object
    {
        if (!$id) { return null; }
        return DB::table('domicilios as d')->leftJoin('calles as c','c.id_calle','=','d.id_calle')
            ->leftJoin('colonias as co','co.id_colonia','=','d.id_colonia')
            ->leftJoin('alcaldias as a','a.ID_Alcaldia','=','co.id_alcaldia')
            ->where('d.id_domicilio',$id)->select('d.*','c.nombre as calle','co.nombre as colonia','a.Alcaldia as alcaldia')->first();
    }
}
