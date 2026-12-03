<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class Usuario extends Authenticatable {
 protected $connection='usuarios';
 protected $table='usuarios';
 protected $primaryKey='ID_Usuario';
 public $timestamps=false;
 protected $guarded=['*'];
 protected $hidden=['Contrasena'];
 public function getAuthPasswordName(): string { return 'Contrasena'; }
 public function getAuthPassword(): string { return (string) $this->Contrasena; }
 public function accede(string $modulo): bool {
  if (!in_array($modulo, ['circunscripciones','oficios'], true)) return false;
  $s=(int)$this->ID_Sistema;
  return $s === 3 || $s===($modulo==='oficios'?2:1);
 }
 public function administraCatalogos(string $modulo): bool {
  return $this->accede($modulo) && (int)$this->ID_Cargo > ($modulo==='oficios'?2:3);
 }
}
