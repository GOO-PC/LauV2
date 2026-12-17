<?php

namespace App\Servicios\Gestiones;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DomiciliosGestiones
{
    public static function coloniasDisponibles(): Builder
    {
        return DB::table('colonias as c')->join('alcaldias as a', 'a.ID_Alcaldia', '=', 'c.id_alcaldia')
            ->where('c.activo', 1)->whereRaw('UPPER(TRIM(a.Alcaldia)) = ?', ['MIGUEL HIDALGO']);
    }

    /** Se llama dentro de la transacción y el bloqueo global de folios. */
    public function obtener(array $datos, string $rol, int $folio): ?int
    {
        $datos = NormalizarCaptura::datos($datos);
        if (($datos['domicilio_foraneo_'.$rol] ?? false) && !empty($datos['direccion_foranea_'.$rol])) {
            $direccion = NormalizarCaptura::calle($datos['direccion_foranea_'.$rol]);
            $huella = hash('sha256', json_encode(['foranea',$direccion,$folio,$rol], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
            return (int) DB::table('domicilios')->insertGetId([
                'id_calle'=>null,'id_colonia'=>null,'codigo_postal'=>null,'numero_exterior'=>null,
                'numero_interior'=>null,'calle_texto'=>$direccion,'huella'=>$huella,
            ], 'id_domicilio');
        }
        $colonia = isset($datos['id_colonia_'.$rol]) ? (int) $datos['id_colonia_'.$rol] : null;
        if (!$colonia) { return null; }
        $calle = isset($datos['id_calle_'.$rol]) ? (int) $datos['id_calle_'.$rol] : null;
        $codigo = $datos['codigo_postal_'.$rol] ?? null;
        $exterior = $datos['numero_exterior_'.$rol] ?? null;
        $interior = $datos['numero_interior_'.$rol] ?? null;
        $texto = $datos['calle_texto_'.$rol] ?? null;
        $registroColonia = self::coloniasDisponibles()->where('c.id_colonia', $colonia)->first(['c.id_alcaldia']);
        if (!$registroColonia) {
            throw ValidationException::withMessages(['id_colonia_'.$rol=>'Selecciona una colonia activa de Miguel Hidalgo.']);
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
        if ($calle === null) {
            $calle = $this->registrarCalle($texto, (int) $registroColonia->id_alcaldia, $colonia, $rol);
            $texto = null;
        }
        $clave = [$calle,$colonia,$codigo,$exterior,$interior,$texto];
        // No fusionar domicilios sin un número exterior que permita identificarlos.
        if (!$calle || !$exterior || !preg_match('/^[0-9]/',trim($exterior)) || $texto) { $clave[] = ['nueva',$folio,$rol]; }
        $huella = hash('sha256', json_encode($clave, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
        $existente = DB::table('domicilios')->where('huella',$huella)->value('id_domicilio');
        if ($existente !== null) { return (int) $existente; }
        return (int) DB::table('domicilios')->insertGetId([
            'id_calle'=>$calle,'id_colonia'=>$colonia,'codigo_postal'=>$codigo,'numero_exterior'=>$exterior,
            'numero_interior'=>$interior,'calle_texto'=>$texto,'huella'=>$huella,
        ], 'id_domicilio');
    }

    private function registrarCalle(string $nombre, int $alcaldia, int $colonia, string $rol): int
    {
        $nombre = NormalizarCaptura::calle($nombre);
        $identidad = NormalizarCaptura::identidadCalle($nombre);
        // Las claves importadas tienen su propio origen: comparar también sus nombres
        // normalizados evita duplicarlas al capturar mayúsculas, espacios o acentos distintos.
        $existente = DB::table('calles')->where('id_alcaldia', $alcaldia)
            ->get(['id_calle', 'nombre', 'activo'])
            ->first(fn ($calle) => NormalizarCaptura::identidadCalle($calle->nombre) === $identidad);

        if ($existente) {
            if (!(int) $existente->activo) {
                throw ValidationException::withMessages(['calle_texto_'.$rol => 'La calle ya existe y está inactiva. Solicita la revisión del catálogo.']);
            }
            $id = (int) $existente->id_calle;
            DB::table('calles')->where('id_calle', $id)->update(['nombre' => NormalizarCaptura::calle($existente->nombre)]);
        } else {
            $id = (int) DB::table('calles')->insertGetId([
                'nombre' => $nombre, 'id_alcaldia' => $alcaldia, 'activo' => 1,
                'clave_normalizada' => hash('sha256', 'captura|'.$alcaldia.'|'.$identidad),
            ], 'id_calle');
        }

        DB::table('calles_colonias')->insertOrIgnore(['id_calle' => $id, 'id_colonia' => $colonia]);

        return $id;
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
