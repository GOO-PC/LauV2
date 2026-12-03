<?php
namespace App\Models\Circunscripciones;
use Illuminate\Database\Eloquent\Model;
class TipoGestion extends Model {
 protected $table='tiposgestion';protected $primaryKey='ID_TipoGestion';public $timestamps=false;protected $guarded=['*'];
 public function gestiones(){return $this->hasMany(Gestion::class,'ID_TipoGestion','ID_TipoGestion');}
}
