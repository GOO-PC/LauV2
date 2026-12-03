<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Servicios\Gestiones\ArchivoAnualGestiones;
use App\Servicios\Gestiones\OperacionesGestiones;
use App\Servicios\Gestiones\PrepararBaseGestiones;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Ejecutar únicamente en dos bases MySQL vacías que terminen en _pruebas. */
class ArchivoAnualMysqlTest extends TestCase
{
    public function test_unificacion_colisiones_archivo_y_folio_global(): void
    {
        if (getenv('LAURA_PRUEBAS_MYSQL') !== '1' || DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Prueba MySQL optativa; consulte documentacion/PRUEBAS.md.');
        }
        foreach ([DB::connection(),DB::connection('usuarios')] as $conexion) {
            self::assertStringEndsWith('_pruebas',$conexion->getDatabaseName());
            self::assertSame(0,$conexion->table('information_schema.TABLES')->where('TABLE_SCHEMA',$conexion->getDatabaseName())->count(),'La base de pruebas debe estar vacía.');
        }
        Carbon::setTestNow(Carbon::parse('2026-12-31 23:59:59','America/Mexico_City'));
        try {
            foreach (['gestiones','gestionesdos'] as $tabla) {
                DB::statement("CREATE TABLE `{$tabla}` (ID_Gestion INT AUTO_INCREMENT PRIMARY KEY, Nombre VARCHAR(75) NOT NULL, ID_TipoGestion INT UNSIGNED NOT NULL, ID_AreaResponsable INT UNSIGNED NOT NULL, ID_Subdireccion INT UNSIGNED NOT NULL, FechaCreate TIMESTAMP NOT NULL, FechaUpdate TIMESTAMP NOT NULL, FechaGestion DATE NULL, Descripcion TEXT NULL) ENGINE=InnoDB");
            }
            $base = ['Nombre'=>'Persona de prueba','ID_TipoGestion'=>1,'ID_AreaResponsable'=>1,'ID_Subdireccion'=>1,'Descripcion'=>'Texto de prueba'];
            DB::table('gestiones')->insert($base+['ID_Gestion'=>10,'FechaCreate'=>'2025-06-01 12:00:00','FechaUpdate'=>'2025-06-02 12:00:00']);
            DB::table('gestiones')->insert($base+['ID_Gestion'=>20,'FechaCreate'=>'2026-06-01 12:00:00','FechaUpdate'=>'2026-06-02 12:00:00']);
            DB::table('gestionesdos')->insert($base+['ID_Gestion'=>10,'FechaCreate'=>'2025-06-03 12:00:00','FechaUpdate'=>'2025-06-04 12:00:00','FechaGestion'=>'2025-06-03']);
            app(PrepararBaseGestiones::class)->ejecutar();
            self::assertSame(3,DB::table('gestiones')->count());
            self::assertSame(21,(int) DB::table('registro_identificadores_gestion')->where('fuente_original','gestionesdos')->value('ID_Gestion'));
            $archivar = app(ArchivoAnualGestiones::class);
            try {
                $archivar->archivar(2025,1);
                self::fail('No debe permitirse archivar 2025 en 2026.');
            } catch (ValidationException $excepcion) {
                self::assertFalse(Schema::hasTable('gestiones2025'));
            }
            $originales = DB::table('gestiones')->whereYear('fecha_referencia',2025)->orderBy('ID_Gestion')->get()->toArray();
            Carbon::setTestNow(Carbon::parse('2027-01-01 00:00:00','America/Mexico_City'));
            self::assertSame(2,$archivar->archivar(2025,1));
            self::assertEquals($originales,DB::table('gestiones2025')->orderBy('ID_Gestion')->get()->toArray());
            self::assertSame(1,DB::table('gestiones')->count());
            self::assertSame(0,$archivar->archivar(2025,1));
            DB::table('cat_colonia')->insert(['idcolonia'=>1,'nombre'=>'Colonia de prueba','codigo_postal'=>11400]);
            DB::table('tiposgestion')->insert(['ID_TipoGestion'=>1,'TipoGestion'=>'Tipo de prueba','Estatus'=>1,'Activo'=>1]);
            DB::table('areasresponsables')->insert(['ID_AreaResponsable'=>1,'AreaResponsable'=>'Área de prueba','Estatus'=>1,'Activo'=>1]);
            DB::table('subdirecciones')->insert(['ID_Subdireccion'=>1,'Subdireccion'=>'Subdirección de prueba','ID_AreaResponsable'=>1,'Estatus'=>1,'Activo'=>1]);
            $operaciones = app(OperacionesGestiones::class);
            $id = $operaciones->crear($base+[
                'FechaGestion'=>'2027-01-01',
                'ID_Colonia'=>1,
                'Calle'=>'Calle de prueba',
                'Urgencia'=>1,
                'Latitud'=>'19.4000000',
                'Longitud'=>'-99.1000000',
            ],1);
            self::assertSame(22,$id);
            self::assertSame(2,DB::table('gestiones')->count());
            self::assertSame(4,DB::table('registro_identificadores_gestion')->count());

            $operaciones->registrarSeguimiento($id,'Seguimiento de prueba');
            $usuarioId = DB::connection('usuarios')->table('usuarios')->insertGetId([
                'Nombre'=>'Administradora',
                'ApellidoP'=>'Prueba',
                'ApellidoM'=>'',
                'Correo'=>'ADMIN@PRUEBA.TEST',
                'Contrasena'=>Hash::make('clave-de-prueba'),
                'ID_Cargo'=>4,
                'ID_Sistema'=>3,
                'Estatus'=>1,
            ]);
            $this->actingAs(Usuario::findOrFail($usuarioId));

            $this->get(route('gestiones.editar',$id))->assertOk()
                ->assertSee('id="mapaUbicacion"',false)
                ->assertSee('data-editable="true"',false);
            $this->get(route('gestiones.detalle',$id))->assertOk()
                ->assertSee('data-editable="false"',false)
                ->assertSee('Seguimiento de prueba');

            $datosActualizados = [
                'Nombre'=>'Persona editada',
                'ApellidoP'=>'Apellido editado',
                'ApellidoM'=>'',
                'Calle'=>'Calle actualizada',
                'Exterior'=>'15',
                'Interior'=>'2',
                'ID_Colonia'=>1,
                'ID_TipoGestion'=>1,
                'ID_AreaResponsable'=>1,
                'ID_Subdireccion'=>1,
                'Celular'=>'5551234567',
                'Correo'=>'persona@example.test',
                'Descripcion'=>'Descripción actualizada',
                'Urgencia'=>2,
                'FechaGestion'=>'2027-01-01',
                'FSUAC'=>'SUAC-EDITADO',
                'FCESAC'=>'CESAC-EDITADO',
                'Latitud'=>'19.4326080',
                'Longitud'=>'-99.1332090',
            ];
            $this->put(route('gestiones.actualizar',$id),$datosActualizados)
                ->assertRedirect(route('gestiones.detalle',$id));
            $actualizada = DB::table('gestiones')->where('ID_Gestion',$id)->first();
            self::assertSame('Persona editada',$actualizada->Nombre);
            self::assertSame('Calle actualizada',$actualizada->Calle);
            self::assertEqualsWithDelta(19.432608,(float)$actualizada->Latitud,0.0000001);
            self::assertEqualsWithDelta(-99.133209,(float)$actualizada->Longitud,0.0000001);
            self::assertSame('nueva',$actualizada->fuente_original);
            self::assertSame($id,(int)$actualizada->id_original);
            self::assertStringContainsString('Seguimiento de prueba',$actualizada->Seguimiento);
            self::assertSame(2,(int)$actualizada->Estatus);
            $this->get(route('gestiones.editar',10))->assertStatus(409);
            $this->put(route('gestiones.actualizar',10),$datosActualizados)->assertStatus(409);

            $operaciones->cerrar($id);
            $this->get(route('gestiones.editar',$id))->assertStatus(409);
            $this->put(route('gestiones.actualizar',$id),$datosActualizados)->assertStatus(409);
            $this->artisan('gestiones:verificar')->assertExitCode(0);
        } finally {
            Carbon::setTestNow();
        }
    }
}
