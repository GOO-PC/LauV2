<?php

namespace App\Models\Circunscripciones;

use Illuminate\Database\Eloquent\Model;

/** Solo representa la tabla operativa; las escrituras pasan por OperacionesGestiones. */
class Gestion extends Model
{
    protected $table = 'gestiones';
    protected $primaryKey = 'ID_Gestion';
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = ['*'];

    public function domicilioGestion()
    {
        return $this->belongsTo(Domicilio::class, 'id_domicilio_gestion', 'id_domicilio');
    }

    public function domicilioSolicitante()
    {
        return $this->belongsTo(Domicilio::class, 'id_domicilio_solicitante', 'id_domicilio');
    }

    public function tipoGestion()
    {
        return $this->belongsTo(TipoGestion::class,'ID_TipoGestion','ID_TipoGestion');
    }
}
