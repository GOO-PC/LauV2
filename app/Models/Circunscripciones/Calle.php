<?php
namespace App\Models\Circunscripciones;
use Illuminate\Database\Eloquent\Model;
class Calle extends Model {
    protected $table = 'calles';
    protected $primaryKey = 'id_calle';
    public $timestamps = false;
    protected $guarded = ['*'];
    public function colonias() { return $this->belongsToMany(Colonia::class, 'calles_colonias', 'id_calle', 'id_colonia'); }
}
