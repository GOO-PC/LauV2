<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Servicios\Gestiones\NormalizarCaptura;
use App\Servicios\Gestiones\OperacionesGestiones;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CapturaDomiciliosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Estas pruebas nunca utilizan las bases de datos configuradas en .env.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        self::assertSame(':memory:', DB::connection()->getDatabaseName());

        Schema::create('alcaldias', function (Blueprint $tabla): void {
            $tabla->increments('ID_Alcaldia');
            $tabla->string('Alcaldia');
        });
        foreach (['colonias' => 'id_colonia', 'calles' => 'id_calle'] as $nombre => $pk) {
            Schema::create($nombre, function (Blueprint $tabla) use ($pk): void {
                $tabla->increments($pk);
                $tabla->string('nombre');
                $tabla->unsignedInteger('id_alcaldia')->nullable();
                $tabla->foreign('id_alcaldia')->references('ID_Alcaldia')->on('alcaldias');
                $tabla->integer('activo')->default(1);
                $tabla->string('clave_normalizada')->unique();
            });
        }
        Schema::create('calles_colonias', function (Blueprint $tabla): void {
            $tabla->unsignedInteger('id_calle');
            $tabla->unsignedInteger('id_colonia');
            $tabla->foreign('id_calle')->references('id_calle')->on('calles');
            $tabla->foreign('id_colonia')->references('id_colonia')->on('colonias');
            $tabla->primary(['id_calle', 'id_colonia']);
        });
        Schema::create('codigos_postales', fn (Blueprint $tabla) => $tabla->string('codigo_postal')->primary());
        Schema::create('colonias_codigos_postales', function (Blueprint $tabla): void {
            $tabla->integer('id_colonia');
            $tabla->string('codigo_postal');
        });
        Schema::create('domicilios', function (Blueprint $tabla): void {
            $tabla->id('id_domicilio');
            $tabla->unsignedInteger('id_calle')->nullable();
            $tabla->unsignedInteger('id_colonia')->nullable();
            $tabla->foreign('id_calle')->references('id_calle')->on('calles');
            $tabla->foreign('id_colonia')->references('id_colonia')->on('colonias');
            foreach (['codigo_postal', 'numero_exterior', 'numero_interior', 'calle_texto'] as $campo) {
                $tabla->string($campo)->nullable();
            }
            $tabla->string('huella')->unique();
        });
        foreach (['tiposgestion' => ['ID_TipoGestion', 'TipoGestion'], 'areasresponsables' => ['ID_AreaResponsable', 'AreaResponsable'], 'subdirecciones' => ['ID_Subdireccion', 'Subdireccion'], 'origen' => ['ID_Origen', 'Origen']] as $nombre => [$pk, $etiqueta]) {
            Schema::create($nombre, function (Blueprint $tabla) use ($pk, $etiqueta): void {
                $tabla->increments($pk);
                $tabla->string($etiqueta);
                $tabla->integer('Activo')->default(1);
                $tabla->integer('Estatus')->default(1);
            });
            DB::table($nombre)->insert([$pk => 1, $etiqueta => 'CATÁLOGO DE PRUEBA']);
        }
        Schema::create('control_gestiones', function (Blueprint $tabla): void {
            $tabla->integer('id')->primary();
            $tabla->integer('ultimo_id');
            $tabla->boolean('importacion_completa');
        });
        Schema::create('archivos_anuales_gestiones', fn (Blueprint $tabla) => $tabla->integer('anio')->primary());
        Schema::create('registro_identificadores_gestion', function (Blueprint $tabla): void {
            $tabla->integer('ID_Gestion')->primary();
            $tabla->string('fuente_original');
            $tabla->integer('id_original');
            $tabla->integer('anio_archivo')->nullable();
        });
        Schema::create('gestiones', function (Blueprint $tabla): void {
            $tabla->integer('ID_Gestion')->primary();
            foreach (['Nombre', 'ApellidoP', 'ApellidoM', 'Correo', 'Celular', 'Descripcion', 'FSUAC', 'FCESAC', 'FechaGestion', 'fecha_referencia', 'fuente_original'] as $campo) {
                $tabla->text($campo)->nullable();
            }
            $tabla->json('datos_geograficos_originales')->nullable();
            foreach (['ID_Usuario', 'ID_TipoGestion', 'ID_AreaResponsable', 'ID_Subdireccion', 'id_original', 'id_domicilio_gestion', 'id_domicilio_solicitante', 'Estatus', 'Activo', 'Urgencia'] as $campo) {
                $tabla->integer($campo);
            }
            $tabla->integer('ID_Origen')->nullable();
        });
        Schema::create('archivos_gestion', function (Blueprint $tabla): void {
            $tabla->integer('ID_Gestion')->nullable();
            $tabla->integer('Estatus');
            $tabla->string('Archivo');
            $tabla->dateTime('Fecha')->nullable();
        });
        Schema::create('seguimientos_gestion', function (Blueprint $tabla): void {
            $tabla->integer('ID_Gestion');
            $tabla->text('texto');
            $tabla->dateTime('fecha');
            $tabla->integer('id_usuario');
            $tabla->boolean('heredado');
        });

        DB::table('alcaldias')->insert([['ID_Alcaldia' => 11, 'Alcaldia' => 'MIGUEL HIDALGO'], ['ID_Alcaldia' => 2, 'Alcaldia' => 'OTRA ALCALDÍA']]);
        foreach ([[1, 'COLONIA UNO', 11, 1], [2, 'COLONIA DOS', 11, 1], [3, 'COLONIA OTRA ALCALDÍA', 2, 1], [4, 'COLONIA INACTIVA', 11, 0], [5, 'COLONIA SIN ALCALDÍA', null, 1]] as [$id, $nombre, $alcaldia, $activo]) {
            DB::table('colonias')->insert(['id_colonia' => $id, 'nombre' => $nombre, 'id_alcaldia' => $alcaldia, 'activo' => $activo, 'clave_normalizada' => hash('sha256', $nombre)]);
        }
        foreach ([[1, 'AVENIDA EXISTENTE', 11, 1], [2, 'CALLE OTRA ALCALDÍA', 2, 3]] as [$id, $nombre, $alcaldia, $colonia]) {
            DB::table('calles')->insert(['id_calle' => $id, 'nombre' => $nombre, 'id_alcaldia' => $alcaldia, 'clave_normalizada' => hash('sha256', 'importada:'.$nombre)]);
            DB::table('calles_colonias')->insert(['id_calle' => $id, 'id_colonia' => $colonia]);
        }
        DB::table('codigos_postales')->insert(['codigo_postal' => '11000']);
        DB::table('colonias_codigos_postales')->insert([['id_colonia' => 1, 'codigo_postal' => '11000'], ['id_colonia' => 2, 'codigo_postal' => '11000']]);
        DB::table('control_gestiones')->insert(['id' => 1, 'ultimo_id' => 0, 'importacion_completa' => true]);
        $usuario = new Usuario;
        $usuario->ID_Usuario = 1;
        $usuario->ID_Sistema = 1;
        $usuario->Estatus = 1;
        $this->actingAs($usuario);
    }

    private function datos(array $cambios = []): array
    {
        return array_replace([
            'Nombre' => 'María', 'ApellidoP' => 'Peña', 'ApellidoM' => 'López', 'Correo' => 'persona@example.com',
            'Descripcion' => "Reparación de luminaria\nFrente al árbol", 'FSUAC' => 'suac-a1', 'FCESAC' => 'cesac-b2',
            'FechaGestion' => now()->toDateString(), 'ID_TipoGestion' => 1, 'ID_AreaResponsable' => 1, 'ID_Subdireccion' => 1, 'Urgencia' => 1,
            'id_colonia_gestion' => 1, 'id_calle_gestion' => 'libre', 'calle_texto_gestion' => '  calle   peña  ',
            'numero_exterior_gestion' => '10 a', 'numero_interior_gestion' => 'depto b', 'codigo_postal_gestion' => '11000',
            'domicilio_solicitante_mismo' => true, 'domicilio_foraneo_gestion' => false,
        ], $cambios);
    }

    public function test_formulario_solo_envia_colonias_y_catalogos_de_miguel_hidalgo(): void
    {
        $this->get(route('gestiones.nueva'))->assertOk()->assertSee('COLONIA UNO')->assertSee('COLONIA DOS')
            ->assertDontSee('COLONIA OTRA ALCALDÍA')->assertDontSee('COLONIA INACTIVA')->assertDontSee('COLONIA SIN ALCALDÍA')
            ->assertDontSee('CALLE OTRA ALCALDÍA')->assertSee('value="libre"', false);
    }

    public function test_datos_completos_muestra_nombres_de_catalogo_en_lugar_de_identificadores(): void
    {
        DB::table('tiposgestion')->where('ID_TipoGestion', 1)->update(['TipoGestion' => 'ILUMINACIÓN URBANA']);
        DB::table('areasresponsables')->where('ID_AreaResponsable', 1)->update(['AreaResponsable' => 'SERVICIOS PÚBLICOS']);
        DB::table('subdirecciones')->where('ID_Subdireccion', 1)->update(['Subdireccion' => 'ALUMBRADO']);
        DB::table('origen')->where('ID_Origen', 1)->update(['Origen' => 'VENTANILLA']);
        DB::table('registro_identificadores_gestion')->insert([
            'ID_Gestion' => 1270, 'fuente_original' => 'nueva', 'id_original' => 1270,
        ]);
        $domicilio = DB::table('domicilios')->insertGetId([
            'id_calle' => null, 'id_colonia' => null, 'codigo_postal' => null,
            'numero_exterior' => null, 'numero_interior' => null, 'calle_texto' => 'DIRECCIÓN DE PRUEBA',
            'huella' => hash('sha256', 'dirección de prueba'),
        ], 'id_domicilio');
        DB::table('gestiones')->insert([
            'ID_Gestion' => 1270, 'Nombre' => 'ANA', 'ID_Usuario' => 1,
            'ID_TipoGestion' => 1, 'ID_AreaResponsable' => 1, 'ID_Subdireccion' => 1, 'ID_Origen' => 1,
            'id_original' => 1270, 'fuente_original' => 'nueva', 'fecha_referencia' => now()->toDateString(),
            'Estatus' => 1, 'Activo' => 1, 'Urgencia' => 1,
            'id_domicilio_gestion' => $domicilio, 'id_domicilio_solicitante' => $domicilio,
        ]);

        $this->get(route('gestiones.detalle', 1270))->assertOk()
            ->assertSee('Tipo de gestión')->assertSee('ILUMINACIÓN URBANA')
            ->assertSee('Área responsable')->assertSee('SERVICIOS PÚBLICOS')
            ->assertSee('Subdirección')->assertSee('ALUMBRADO')
            ->assertSee('Origen')->assertSee('VENTANILLA')
            ->assertDontSee('ID_TipoGestion')->assertDontSee('ID_AreaResponsable')
            ->assertDontSee('ID_Subdireccion')->assertDontSee('ID_Origen');
    }

    public function test_guardar_crea_calle_relacion_y_gestion_en_mayusculas(): void
    {
        $this->post(route('gestiones.guardar'), $this->datos())->assertRedirect(route('gestiones.detalle', 1));
        $calle = DB::table('calles')->where('nombre', 'CALLE PEÑA')->first();
        self::assertNotNull($calle);
        self::assertSame(11, $calle->id_alcaldia);
        $this->assertDatabaseHas('calles_colonias', ['id_calle' => $calle->id_calle, 'id_colonia' => 1]);
        $this->assertDatabaseHas('domicilios', ['id_calle' => $calle->id_calle, 'calle_texto' => null, 'numero_exterior' => '10 A', 'numero_interior' => 'DEPTO B']);
        $this->assertDatabaseHas('gestiones', ['ID_Gestion' => 1, 'Nombre' => 'MARÍA', 'ApellidoP' => 'PEÑA', 'ApellidoM' => 'LÓPEZ', 'Correo' => 'PERSONA@EXAMPLE.COM', 'FSUAC' => 'SUAC-A1', 'FCESAC' => 'CESAC-B2', 'Descripcion' => "REPARACIÓN DE LUMINARIA\nFRENTE AL ÁRBOL"]);
        // La siguiente captura ya ofrece la calle en el catálogo de la colonia.
        $respuesta = $this->get(route('gestiones.nueva'))->assertOk();
        self::assertTrue($respuesta['callesPorColonia'][1]->contains('id_calle', $calle->id_calle));
        app(OperacionesGestiones::class)->registrarSeguimiento(1, 'Revisión mañana', 1);
        $this->assertDatabaseHas('seguimientos_gestion', ['texto' => 'REVISIÓN MAÑANA']);
    }

    public function test_domicilio_foraneo_guarda_direccion_completa_sin_tocar_catalogos(): void
    {
        $calles = DB::table('calles')->count();
        $relaciones = DB::table('calles_colonias')->count();
        $this->post(route('gestiones.guardar'), $this->datos([
            'domicilio_foraneo_gestion' => true,
            'direccion_foranea_gestion' => '  Calle   5 123, Colonia Centro, Puebla, Puebla, 72000 ',
        ]))->assertRedirect(route('gestiones.detalle', 1));

        $this->assertDatabaseHas('domicilios', [
            'id_calle' => null, 'id_colonia' => null, 'codigo_postal' => null,
            'calle_texto' => 'CALLE 5 123, COLONIA CENTRO, PUEBLA, PUEBLA, 72000',
        ]);
        self::assertSame($calles, DB::table('calles')->count());
        self::assertSame($relaciones, DB::table('calles_colonias')->count());
    }

    public function test_domicilio_foraneo_del_solicitante_tambien_se_captura_sin_catalogos(): void
    {
        $this->post(route('gestiones.guardar'), $this->datos([
            'id_calle_gestion' => 1, 'calle_texto_gestion' => null,
            'domicilio_solicitante_mismo' => false,
            'domicilio_foraneo_solicitante' => true,
            'direccion_foranea_solicitante' => 'Avenida Central 20, Toluca, Estado de México, 50000',
        ]))->assertRedirect(route('gestiones.detalle', 1));

        $this->assertDatabaseHas('domicilios', [
            'id_calle' => null, 'id_colonia' => null,
            'calle_texto' => 'AVENIDA CENTRAL 20, TOLUCA, ESTADO DE MÉXICO, 50000',
        ]);
        self::assertSame(2, DB::table('domicilios')->count());
        self::assertSame(2, DB::table('calles')->count());
        self::assertSame(2, DB::table('calles_colonias')->count());
    }

    public function test_domicilio_foraneo_requiere_direccion_completa(): void
    {
        $this->postJson(route('gestiones.guardar'), $this->datos([
            'domicilio_foraneo_gestion' => true,
            'direccion_foranea_gestion' => ' ',
        ]))->assertUnprocessable()->assertJsonValidationErrors('direccion_foranea_gestion');
        self::assertSame(0, DB::table('domicilios')->count());
    }

    public function test_rechaza_modalidad_de_domicilio_invalida(): void
    {
        $this->postJson(route('gestiones.guardar'), $this->datos([
            'domicilio_foraneo_gestion' => 'desconocido',
        ]))->assertUnprocessable()->assertJsonValidationErrors('domicilio_foraneo_gestion');
        self::assertSame(0, DB::table('domicilios')->count());
    }

    public function test_reutiliza_calle_existente_y_agrega_solo_la_relacion_faltante(): void
    {
        $datos = $this->datos(['id_colonia_gestion' => 2, 'calle_texto_gestion' => ' avenida   existente ']);
        $this->post(route('gestiones.guardar'), $datos)->assertRedirect();
        $this->post(route('gestiones.guardar'), $datos)->assertRedirect();
        self::assertSame(2, DB::table('calles')->count());
        self::assertSame(1, DB::table('calles_colonias')->where('id_calle', 1)->where('id_colonia', 2)->count());
        self::assertSame(1, DB::table('domicilios')->count());
    }

    public function test_ambos_domicilios_comparten_nueva_calle_sin_duplicarla(): void
    {
        $this->post(route('gestiones.guardar'), $this->datos([
            'domicilio_solicitante_mismo' => false, 'id_colonia_solicitante' => 1, 'id_calle_solicitante' => 'libre',
            'calle_texto_solicitante' => 'CALLE PEÑA', 'numero_exterior_solicitante' => '20 b',
        ]))->assertRedirect();
        self::assertSame(1, DB::table('calles')->where('nombre', 'CALLE PEÑA')->count());
        self::assertSame(2, DB::table('domicilios')->count());
    }

    public function test_rechaza_colonias_fuera_de_miguel_hidalgo_en_ambos_domicilios(): void
    {
        $this->postJson(route('gestiones.guardar'), $this->datos(['id_colonia_gestion' => 3]))->assertUnprocessable()->assertJsonValidationErrors('id_colonia_gestion');
        $this->postJson(route('gestiones.guardar'), $this->datos([
            'domicilio_solicitante_mismo' => false, 'id_colonia_solicitante' => 3, 'id_calle_solicitante' => 2,
        ]))->assertUnprocessable()->assertJsonValidationErrors('id_colonia_solicitante');
        self::assertSame(0, DB::table('gestiones')->count());
    }

    public function test_obliga_a_seleccionar_calle_o_escribirla_al_elegir_libre(): void
    {
        $this->postJson(route('gestiones.guardar'), $this->datos(['calle_texto_gestion' => ' ']))->assertUnprocessable()->assertJsonValidationErrors('calle_texto_gestion');
        $this->postJson(route('gestiones.guardar'), $this->datos(['id_calle_gestion' => '', 'calle_texto_gestion' => null]))->assertUnprocessable()->assertJsonValidationErrors('id_calle_gestion');
        $this->postJson(route('gestiones.guardar'), $this->datos(['id_calle_gestion' => 2, 'calle_texto_gestion' => null]))->assertUnprocessable()->assertJsonValidationErrors('id_calle_gestion');
    }

    public function test_error_del_segundo_domicilio_revierte_calle_relacion_y_folio(): void
    {
        $datos = $this->datos(['id_calle_gestion' => null, 'domicilio_solicitante_mismo' => false, 'id_colonia_solicitante' => 3, 'id_calle_solicitante' => 2]);
        try {
            app(OperacionesGestiones::class)->crear($datos, 1);
            self::fail('Debe rechazar el domicilio del solicitante.');
        } catch (ValidationException $error) {
            self::assertArrayHasKey('id_colonia_solicitante', $error->errors());
        }
        self::assertSame(2, DB::table('calles')->count());
        self::assertSame(2, DB::table('calles_colonias')->count());
        self::assertSame(0, DB::table('domicilios')->count());
        self::assertSame(0, DB::table('gestiones')->count());
        self::assertSame(0, DB::table('control_gestiones')->value('ultimo_id'));
    }

    public function test_errores_de_validacion_conservan_la_opcion_libre_y_su_texto(): void
    {
        $this->post(route('gestiones.guardar'), $this->datos(['Nombre' => '']))
            ->assertSessionHasErrors('Nombre')->assertSessionHasInput('id_calle_gestion', 'libre')
            ->assertSessionHasInput('calle_texto_gestion');
        $this->get(route('gestiones.nueva'))->assertOk()->assertSee('data-anterior="libre"', false)->assertSee('value="calle   peña"', false);
    }

    public function test_calle_inactiva_no_se_duplica_ni_se_reactiva_por_captura_libre(): void
    {
        DB::table('calles')->where('id_calle', 1)->update(['activo' => 0]);
        $this->postJson(route('gestiones.guardar'), $this->datos(['calle_texto_gestion' => 'avenida existente']))
            ->assertUnprocessable()->assertJsonValidationErrors('calle_texto_gestion');
        self::assertSame(2, DB::table('calles')->count());
        self::assertSame(0, DB::table('calles')->where('id_calle', 1)->value('activo'));
    }

    public function test_identidad_de_calle_homologa_acentos_y_espacios_pero_preserva_enie(): void
    {
        self::assertSame(NormalizarCaptura::identidadCalle(' Álvaro   Obregón '), NormalizarCaptura::identidadCalle('ALVARO OBREGON'));
        self::assertNotSame(NormalizarCaptura::identidadCalle('PEÑA'), NormalizarCaptura::identidadCalle('PENA'));
    }
}
