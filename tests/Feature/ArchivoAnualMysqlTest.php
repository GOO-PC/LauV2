<?php
namespace Tests\Feature;
use App\Servicios\Gestiones\ArchivoAnualGestiones;
use App\Servicios\Gestiones\OperacionesGestiones;
use App\Servicios\Gestiones\PrepararBaseGestiones;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArchivoAnualMysqlTest extends TestCase
{
    public function test_v2_domicilios_seguimiento_archivo_y_folio_global(): void
    {
        if (getenv('LAURA_PRUEBAS_MYSQL') !== '1' || DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Requiere dos bases MySQL vacías que terminen en _pruebas.');
        }
        foreach ([DB::connection(),DB::connection('usuarios')] as $conexion) {
            self::assertStringEndsWith('_pruebas',$conexion->getDatabaseName());
            self::assertSame(0,$conexion->table('information_schema.TABLES')->where('TABLE_SCHEMA',$conexion->getDatabaseName())->count());
        }
        app(PrepararBaseGestiones::class)->ejecutar();
        DB::table('areasresponsables')->insert(['ID_AreaResponsable'=>1,'AreaResponsable'=>'Área de prueba']);
        DB::table('subdirecciones')->insert(['ID_Subdireccion'=>1,'Subdireccion'=>'Subdirección de prueba','ID_AreaResponsable'=>1]);
        DB::table('tiposgestion')->insert(['ID_TipoGestion'=>1,'TipoGestion'=>'Tipo de prueba','ID_AreaResponsable'=>1]);
        DB::table('control_gestiones')->insert(['id'=>1,'ultimo_id'=>20,'importacion_completa'=>1]);
        DB::table('alcaldias')->insert(['ID_Alcaldia'=>11,'Alcaldia'=>'MIGUEL HIDALGO']);
        DB::table('colonias')->insert(['id_colonia'=>1,'nombre'=>'Colonia de prueba','id_alcaldia'=>11,'clave_normalizada'=>hash('sha256','colonia')]);
        DB::table('calles')->insert(['id_calle'=>1,'nombre'=>'Calle de prueba','clave_normalizada'=>hash('sha256','calle')]);
        DB::table('calles_colonias')->insert(['id_calle'=>1,'id_colonia'=>1]);
        DB::table('codigos_postales')->insert(['codigo_postal'=>'01400']);
        DB::table('colonias_codigos_postales')->insert(['id_colonia'=>1,'codigo_postal'=>'01400']);
        Carbon::setTestNow(Carbon::parse('2026-12-31 23:59:59','America/Mexico_City'));
        try {
            $base=['Nombre'=>'Persona de prueba','ID_TipoGestion'=>1,'ID_AreaResponsable'=>1,'ID_Subdireccion'=>1,'Descripcion'=>'Texto de prueba',
                'id_colonia_gestion'=>1,'id_calle_gestion'=>1,'codigo_postal_gestion'=>'01400','numero_exterior_gestion'=>'10','domicilio_solicitante_mismo'=>true,'Urgencia'=>1];
            $operaciones=app(OperacionesGestiones::class);
            $id=$operaciones->crear($base+['FechaGestion'=>'2025-06-01'],1);
            self::assertSame(21,$id);
            $id2=$operaciones->crear($base+['FechaGestion'=>'2026-06-01'],1);
            self::assertSame(22,$id2);
            self::assertSame(1,DB::table('domicilios')->count());
            $operaciones->registrarSeguimiento($id,'Seguimiento de prueba',1);
            $archivar=app(ArchivoAnualGestiones::class);
            try { $archivar->archivar(2025,1); self::fail('No debe archivarse en 2026.'); }
            catch (ValidationException) { self::assertFalse(Schema::hasTable('gestiones2025')); }
            $original=DB::table('gestiones')->where('ID_Gestion',$id)->first();
            Carbon::setTestNow(Carbon::parse('2027-01-01 00:00:00','America/Mexico_City'));
            self::assertSame(1,$archivar->archivar(2025,1));
            self::assertEquals($original,DB::table('gestiones2025')->where('ID_Gestion',$id)->first());
            self::assertSame(1,DB::table('seguimientos_gestion')->where('ID_Gestion',$id)->count());
            self::assertSame(0,$archivar->archivar(2025,1));
            self::assertSame(23,$operaciones->crear($base+['FechaGestion'=>'2027-01-01'],1));
            $this->artisan('gestiones:verificar')->assertExitCode(0);
        } finally { Carbon::setTestNow(); }
    }
}
