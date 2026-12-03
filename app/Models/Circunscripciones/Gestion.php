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

    public function colonia()
    {
        return $this->belongsTo(Colonia::class,'ID_Colonia','idcolonia');
    }

    public function tipoGestion()
    {
        return $this->belongsTo(TipoGestion::class,'ID_TipoGestion','ID_TipoGestion');
    }
}
