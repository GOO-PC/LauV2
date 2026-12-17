<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GeocodificarDomicilioController extends Controller
{
    public function __invoke(Request $solicitud): JsonResponse
    {
        $datos = $solicitud->validate(['direccion' => ['required', 'string', 'min:5', 'max:500']]);
        $direccion = Str::squish($datos['direccion']);
        $clave = 'geocodificacion:'.hash('sha256', config('services.geocodificacion.url').'|'.Str::lower($direccion));
        $resultados = Cache::get($clave);

        if ($resultados !== null) {
            return response()->json(['resultados' => $resultados]);
        }

        // Límite compartido por toda la aplicación, incluso entre usuarios distintos.
        if (! Cache::add('geocodificacion:consulta-en-curso', true, 2)) {
            return response()->json(['message' => 'Espera dos segundos antes de volver a ubicar una dirección.'], 429);
        }

        try {
            $respuesta = Http::acceptJson()->withUserAgent(config('services.geocodificacion.user_agent'))
                ->withOptions(['verify' => config('services.geocodificacion.ca_bundle') ?: true])
                ->connectTimeout(5)->timeout(10)
                ->get(config('services.geocodificacion.url'), [
                    'q' => $direccion,
                    'format' => 'jsonv2',
                    'countrycodes' => 'mx',
                    'accept-language' => 'es',
                    'addressdetails' => 1,
                    'zoom' => 18,
                    'limit' => 5,
                ]);
        } catch (ConnectionException) {
            return $this->noDisponible();
        }

        $contenido = $respuesta->json();
        if (! $respuesta->successful() || ! is_array($contenido) || ! array_is_list($contenido)) {
            return $this->noDisponible();
        }

        $resultados = collect($contenido)->filter(fn ($lugar) => is_array($lugar)
            && is_numeric($lugar['lat'] ?? null) && is_numeric($lugar['lon'] ?? null)
            && abs((float) $lugar['lat']) <= 90 && abs((float) $lugar['lon']) <= 180
            && is_string($lugar['display_name'] ?? null))
            ->take(5)->map(fn ($lugar) => [
                'latitud' => (float) $lugar['lat'],
                'longitud' => (float) $lugar['lon'],
                'nombre' => $lugar['display_name'],
            ])->values()->all();

        Cache::put($clave, $resultados, now()->addDay());

        return response()->json(['resultados' => $resultados]);
    }

    private function noDisponible(): JsonResponse
    {
        return response()->json(['message' => 'No se pudo consultar la dirección. Intenta de nuevo o usa el GPS o el mapa.'], 503);
    }
}
