<?php
namespace App\Models\Circunscripciones;
use Illuminate\Database\Eloquent\Model;
class Domicilio extends Model {
    protected $table = 'domicilios';
    protected $primaryKey = 'id_domicilio';
    public $timestamps = false;
    protected $guarded = ['*'];
    public function colonia() { return $this->belongsTo(Colonia::class, 'id_colonia', 'id_colonia'); }
    public function calle() { return $this->belongsTo(Calle::class, 'id_calle', 'id_calle'); }
}
