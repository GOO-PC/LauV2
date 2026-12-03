<?php

namespace App\Http\Controllers\Autenticacion;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SesionController extends Controller
{
    public function mostrar() { return view('autenticacion.iniciar'); }

    public function iniciar(Request $solicitud)
    {
        $datos = $solicitud->validate(['correo'=>['required','email','max:255'],'password'=>['required','string']]);
        $correo = mb_strtoupper(trim($datos['correo']),'UTF-8');
        if (!Auth::attempt(['Correo'=>$correo,'password'=>$datos['password'],'Estatus'=>1]) || !$solicitud->user()->accede('circunscripciones')) {
            Auth::logout();
            $solicitud->session()->invalidate();
            $solicitud->session()->regenerateToken();
            throw ValidationException::withMessages(['correo'=>'Las credenciales no son válidas o no tienes acceso a gestiones.']);
        }
        $solicitud->session()->regenerate();
        return redirect()->route('home');
    }

    public function cerrar(Request $solicitud)
    {
        Auth::logout();
        $solicitud->session()->invalidate();
        $solicitud->session()->regenerateToken();
        return redirect()->route('login');
    }
}
