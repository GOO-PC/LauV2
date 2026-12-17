<?php

namespace App\Http\Requests;

use App\Servicios\Gestiones\DomiciliosGestiones;
use App\Servicios\Gestiones\NormalizarCaptura;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarGestion extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $datos = NormalizarCaptura::datos($this->all());
        foreach (['gestion', 'solicitante'] as $rol) {
            $foraneo = filter_var($datos['domicilio_foraneo_'.$rol] ?? false, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($foraneo !== null) {
                $datos['domicilio_foraneo_'.$rol] = $foraneo ? '1' : '0';
            }
            $foraneo = $foraneo === true;
            $libre = ($datos['id_calle_'.$rol] ?? null) === 'libre';
            $datos['calle_libre_'.$rol] = $libre && !$foraneo;
            if ($foraneo) {
                $datos['id_calle_'.$rol] = null;
            }
            if ($libre) {
                $datos['id_calle_'.$rol] = null;
            }
        }
        $this->merge($datos);
    }

    public function authorize(): bool
    {
        return $this->user()?->accede('circunscripciones') ?? false;
    }

    public function rules(): array
    {
        $reglas = [
            'Nombre' => ['required','string','max:75'],
            'ApellidoP' => ['nullable','string','max:50'],
            'ApellidoM' => ['nullable','string','max:50'],
            'ID_TipoGestion' => ['required','integer',Rule::exists('tiposgestion','ID_TipoGestion')->where('Estatus', 1)->where('Activo', 1)],
            'ID_AreaResponsable' => ['required','integer',Rule::exists('areasresponsables','ID_AreaResponsable')->where('Estatus', 1)->where('Activo', 1)],
            'ID_Subdireccion' => ['required','integer',Rule::exists('subdirecciones','ID_Subdireccion')->where('Estatus', 1)->where('Activo', 1)],
            'Celular' => ['nullable','digits_between:10,15'],
            'Correo' => ['nullable','email','max:50'],
            'Descripcion' => ['required','string','max:10000'],
            'Urgencia' => ['required','integer','in:1,2'],
            'FechaGestion' => ['required','date_format:Y-m-d','after_or_equal:'.now()->subYear()->startOfYear()->toDateString(),'before_or_equal:'.now()->toDateString()],
            'FSUAC' => ['nullable','string','max:50'],
            'FCESAC' => ['nullable','string','max:50'],
            'Latitud' => ['nullable','numeric','between:-90,90','required_with:Longitud'],
            'Longitud' => ['nullable','numeric','between:-180,180','required_with:Latitud'],
        ];
        $reglas['domicilio_solicitante_mismo'] = ['required','boolean'];
        foreach (['gestion','solicitante'] as $rol) {
            $requerida = $rol === 'gestion' ? 'required' : 'required_if:domicilio_solicitante_mismo,0';
            $excluir = $rol === 'solicitante' ? ['exclude_if:domicilio_solicitante_mismo,1'] : [];
            $domicilioRequerido = $rol === 'gestion' || !$this->boolean('domicilio_solicitante_mismo');
            $foraneo = $this->boolean('domicilio_foraneo_'.$rol);
            $libre = $this->boolean('calle_libre_'.$rol);
            $reglas['domicilio_foraneo_'.$rol] = [...$excluir,'sometimes','boolean'];
            $reglas['direccion_foranea_'.$rol] = [...$excluir,Rule::requiredIf($domicilioRequerido && $foraneo),'nullable','string','max:255'];
            $reglas['id_colonia_'.$rol] = [...$excluir,...($foraneo ? ['exclude_if:domicilio_foraneo_'.$rol.',1'] : []),$requerida,'nullable','integer',Rule::exists('colonias','id_colonia')
                ->where(fn ($consulta) => $consulta->whereIn('id_colonia', DomiciliosGestiones::coloniasDisponibles()->select('c.id_colonia')))];
            $reglas['id_calle_'.$rol] = [...$excluir,...($foraneo ? ['exclude_if:domicilio_foraneo_'.$rol.',1'] : []),Rule::requiredIf($domicilioRequerido && !$libre),'nullable','integer',Rule::exists('calles','id_calle')->where('activo',1)];
            $reglas['calle_texto_'.$rol] = [...$excluir,...($foraneo ? ['exclude_if:domicilio_foraneo_'.$rol.',1'] : []),Rule::requiredIf($domicilioRequerido && $libre),'nullable','string','max:255'];
            $reglas['codigo_postal_'.$rol] = [...$excluir,...($foraneo ? ['exclude_if:domicilio_foraneo_'.$rol.',1'] : []),'nullable','regex:/^[0-9]{5}$/',Rule::exists('codigos_postales','codigo_postal')];
            $reglas['numero_exterior_'.$rol] = [...$excluir,'nullable','string','max:100'];
            $reglas['numero_interior_'.$rol] = [...$excluir,'nullable','string','max:100'];
        }
        return $reglas;
    }

    public function attributes(): array
    {
        return [
            'Nombre'=>'nombre','ApellidoP'=>'apellido paterno','ApellidoM'=>'apellido materno',
            'id_colonia_gestion'=>'colonia de la gestión','id_calle_gestion'=>'calle de la gestión',
            'id_colonia_solicitante'=>'colonia del solicitante','id_calle_solicitante'=>'calle del solicitante',
            'domicilio_foraneo_gestion'=>'tipo de domicilio de la gestión','domicilio_foraneo_solicitante'=>'tipo de domicilio del solicitante',
            'direccion_foranea_gestion'=>'dirección completa de la gestión','direccion_foranea_solicitante'=>'dirección completa del solicitante',
            'ID_TipoGestion'=>'tipo de gestión','ID_AreaResponsable'=>'área responsable','ID_Subdireccion'=>'subdirección',
            'FechaGestion'=>'fecha de gestión','Urgencia'=>'urgencia','Descripcion'=>'descripción',
        ];
    }
}
