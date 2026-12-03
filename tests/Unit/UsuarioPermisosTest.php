<?php
namespace Tests\Unit;
use App\Models\Usuario;
use PHPUnit\Framework\TestCase;
class UsuarioPermisosTest extends TestCase {
 public function test_sistema_1_solo_accede_circunscripciones():void { $u=new Usuario();$u->ID_Sistema=1;$u->ID_Cargo=2;self::assertTrue($u->accede('circunscripciones'));self::assertFalse($u->accede('oficios')); }
 public function test_sistema_3_accede_ambos():void { $u=new Usuario();$u->ID_Sistema=3;$u->ID_Cargo=4;self::assertTrue($u->accede('circunscripciones'));self::assertTrue($u->accede('oficios')); }
 public function test_catalogos_segun_cargo():void { $u=new Usuario();$u->ID_Sistema=3;$u->ID_Cargo=3;self::assertFalse($u->administraCatalogos('circunscripciones'));self::assertTrue($u->administraCatalogos('oficios')); }
}
