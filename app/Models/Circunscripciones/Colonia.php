<?php
namespace App\Models\Circunscripciones;
use Illuminate\Database\Eloquent\Model;
class Colonia extends Model {
 protected $table='cat_colonia';protected $primaryKey='idcolonia';public $timestamps=false;protected $guarded=['*'];
 public function gestiones(){return $this->hasMany(Gestion::class,'ID_Colonia','idcolonia');}
}
