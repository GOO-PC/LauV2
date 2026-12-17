<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class GeocodificarDomicilioTest extends TestCase
{
    private function ingresar(int $sistema = 1): void
    {
        $usuario = new Usuario;
        $usuario->ID_Usuario = 1;
        $usuario->ID_Sistema = $sistema;
        $usuario->Estatus = 1;
        $this->actingAs($usuario);
    }

    public function test_solo_usuarios_con_acceso_pueden_buscar_direcciones(): void
    {
        Http::preventStrayRequests();
        $this->postJson(route('gestiones.geocodificar'), ['direccion' => 'Avenida Juárez, Ciudad de México'])->assertUnauthorized();
        $this->ingresar(2);
        $this->postJson(route('gestiones.geocodificar'), ['direccion' => 'Avenida Juárez, Ciudad de México'])->assertForbidden();
    }

    public function test_busca_en_mexico_filtra_coordenadas_invalidas_y_reutiliza_cache(): void
    {
        $this->ingresar();
        Http::fake(['*' => Http::response([
            ['lat' => '19.4352', 'lon' => '-99.1412', 'display_name' => 'Avenida Juárez, Centro, Ciudad de México'],
            ['lat' => '190', 'lon' => '-99', 'display_name' => 'Fuera de rango'],
        ])]);
        $direccion = ['direccion' => 'Avenida Juárez, Centro, Ciudad de México'];
        $esperado = ['resultados' => [['latitud' => 19.4352, 'longitud' => -99.1412, 'nombre' => 'Avenida Juárez, Centro, Ciudad de México']]];

        $this->postJson(route('gestiones.geocodificar'), $direccion)->assertOk()->assertExactJson($esperado);
        $this->postJson(route('gestiones.geocodificar'), $direccion)->assertOk()->assertExactJson($esperado);
        Http::assertSentCount(1);
        Http::assertSent(fn ($solicitud) => $solicitud['q'] === $direccion['direccion']
            && $solicitud['countrycodes'] === 'mx'
            && (int) $solicitud['addressdetails'] === 1
            && (int) $solicitud['zoom'] === 18
            && $solicitud->hasHeader('User-Agent', config('services.geocodificacion.user_agent')));
    }

    public function test_limita_consultas_distintas_para_toda_la_aplicacion(): void
    {
        $this->ingresar();
        Http::fake(['*' => Http::response([])]);
        $this->postJson(route('gestiones.geocodificar'), ['direccion' => 'Avenida Juárez, Centro'])->assertOk()->assertExactJson(['resultados' => []]);
        $this->postJson(route('gestiones.geocodificar'), ['direccion' => 'Otra calle, Centro'])->assertStatus(429);
        $this->travel(3)->seconds();
        $this->postJson(route('gestiones.geocodificar'), ['direccion' => 'Otra calle, Centro'])->assertOk();
        Http::assertSentCount(2);
    }

    public function test_muestra_error_cuando_el_proveedor_falla(): void
    {
        $this->ingresar();
        Http::fake(['*' => Http::response('No disponible', 503)]);
        $this->postJson(route('gestiones.geocodificar'), ['direccion' => 'Avenida Juárez, Centro'])->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_muestra_error_cuando_no_hay_conexion(): void
    {
        $this->ingresar();
        Http::fake(['*' => Http::failedConnection()]);
        $this->postJson(route('gestiones.geocodificar'), ['direccion' => 'Avenida Juárez, Centro'])->assertStatus(503)->assertJsonStructure(['message']);
    }

    public function test_valida_la_direccion_antes_de_consultar(): void
    {
        $this->ingresar();
        Http::preventStrayRequests();
        $this->postJson(route('gestiones.geocodificar'), ['direccion' => ''])->assertUnprocessable()->assertJsonValidationErrors('direccion');
    }

    public function test_formulario_muestra_mapa_al_final_y_restaura_coordenadas(): void
    {
        $this->withSession(['_old_input' => ['Latitud' => '19.43', 'Longitud' => '-99.17']]);
        request()->setLaravelSession(app('session')->driver());
        $this->view('gestiones.nueva', [
            'colonias' => collect([(object) ['id_colonia' => 1, 'nombre' => 'Centro', 'alcaldia' => 'Cuauhtémoc']]),
            'tipos' => collect(), 'areas' => collect(), 'subdirecciones' => collect(),
            'callesPorColonia' => [], 'codigosPorColonia' => [],
            'errors' => new ViewErrorBag,
        ])->assertSeeInOrder(['Seguimiento', 'Ubicación en el mapa', 'Usar mi ubicación GPS', 'Ubicar dirección', 'Ubicar coordenadas', 'id="mapaUbicacion"', 'Guardar gestión'], false)
            ->assertSee('data-latitud="19.43"', false)->assertSee('data-longitud="-99.17"', false);
    }
}
