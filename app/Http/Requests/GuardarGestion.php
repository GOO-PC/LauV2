<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarGestion extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->accede('circunscripciones') ?? false;
    }

    public function rules(): array
    {
        return [
            'Nombre' => ['required','string','max:75'],
            'ApellidoP' => ['nullable','string','max:50'],
            'ApellidoM' => ['nullable','string','max:50'],
            'Calle' => ['required','string','max:255'],
            'Exterior' => ['nullable','string','max:25'],
            'Interior' => ['nullable','string','max:50'],
            'ID_Colonia' => ['required','integer',Rule::exists('cat_colonia','idcolonia')->where('activo', '1')],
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
    }

    public function attributes(): array
    {
        return ['Nombre'=>'nombre','ApellidoP'=>'apellido paterno','ApellidoM'=>'apellido materno', 'Calle'=>'calle', 'ID_Colonia'=>'colonia','ID_TipoGestion'=>'tipo de gestión','ID_AreaResponsable'=>'área responsable','ID_Subdireccion'=>'subdirección','FechaGestion'=>'fecha de gestión','Urgencia'=>'urgencia',        'Descripcion'=>'descripción','Latitud'=>'latitud','Longitud'=>'longitud'];
    }
}
