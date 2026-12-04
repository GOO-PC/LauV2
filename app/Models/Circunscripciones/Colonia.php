<?php
namespace App\Models\Circunscripciones;
use Illuminate\Database\Eloquent\Model;
class Colonia extends Model {
    protected $table = 'colonias';
    protected $primaryKey = 'id_colonia';
    public $timestamps = false;
    protected $guarded = ['*'];
    public function calles() { return $this->belongsToMany(Calle::class, 'calles_colonias', 'id_colonia', 'id_calle'); }
    public function domicilios() { return $this->hasMany(Domicilio::class, 'id_colonia', 'id_colonia'); }
}
