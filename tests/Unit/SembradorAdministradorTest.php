<?php

namespace Tests\Unit;

use Database\Seeders\SembradorAdministrador;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SembradorAdministradorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.usuarios' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'laura.admin.email' => 'admin@empresa.com',
            'laura.admin.password' => 'test-secret-password',
        ]);
        DB::purge('usuarios');

        Schema::connection('usuarios')->create('usuarios', function (Blueprint $table): void {
            $table->increments('ID_Usuario');
            $table->string('Nombre');
            $table->string('ApellidoP');
            $table->string('ApellidoM');
            $table->string('Correo')->unique();
            $table->string('Contrasena');
            $table->unsignedInteger('ID_Sistema');
            $table->unsignedInteger('ID_Cargo');
            $table->timestamp('FechaCreate')->useCurrent();
            $table->timestamp('FechaUpdate')->useCurrent();
            $table->unsignedInteger('Estatus')->default(1);
        });
    }

    public function test_it_creates_an_admin_with_all_module_privileges(): void
    {
        (new SembradorAdministrador())->run();

        $admin = DB::connection('usuarios')->table('usuarios')->where('Correo', 'ADMIN@EMPRESA.COM')->first();

        self::assertNotNull($admin);
        self::assertTrue(Hash::check('test-secret-password', $admin->Contrasena));
        self::assertSame(3, (int) $admin->ID_Sistema);
        self::assertSame(4, (int) $admin->ID_Cargo);
        self::assertSame('Administrador', $admin->Nombre);
        self::assertSame(1, (int) $admin->Estatus);
    }

    public function test_it_upgrades_existing_admin_privileges_without_changing_password(): void
    {
        $originalPassword = Hash::make('existing-secret-password');
        DB::connection('usuarios')->table('usuarios')->insert([
            'Correo' => 'ADMIN@EMPRESA.COM',
            'Contrasena' => $originalPassword,
            'ID_Sistema' => 1,
            'ID_Cargo' => 1,
            'Nombre' => 'Administrador',
            'ApellidoP' => '',
            'ApellidoM' => '',
        ]);

        (new SembradorAdministrador())->run();

        $admin = DB::connection('usuarios')->table('usuarios')->where('Correo', 'ADMIN@EMPRESA.COM')->first();

        self::assertSame($originalPassword, $admin->Contrasena);
        self::assertSame(3, (int) $admin->ID_Sistema);
        self::assertSame(4, (int) $admin->ID_Cargo);
        self::assertSame(1, DB::connection('usuarios')->table('usuarios')->count());
    }
}
