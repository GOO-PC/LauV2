<?php

use App\Http\Controllers\Autenticacion\SesionController;
use App\Http\Controllers\ArchivoGestionesController;
use App\Http\Controllers\CatalogosController;
use App\Http\Controllers\GestionesController;
use App\Http\Controllers\PanelGestionesController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login',[SesionController::class,'mostrar'])->name('login');
    Route::post('/login',[SesionController::class,'iniciar'])->middleware('throttle:5,1')->name('login.store');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/logout',[SesionController::class,'cerrar'])->name('logout');
    Route::middleware('modulo:circunscripciones')->group(function (): void {
        Route::get('/',[PanelGestionesController::class,'indice'])->name('home');
        Route::get('/gestiones',[GestionesController::class,'indice'])->name('gestiones.indice');
        Route::get('/gestiones/nueva',[GestionesController::class,'nueva'])->name('gestiones.nueva');
        Route::post('/gestiones',[GestionesController::class,'guardar'])->name('gestiones.guardar');
        Route::get('/gestiones/{gestion}/editar',[GestionesController::class,'editar'])->whereNumber('gestion')->name('gestiones.editar');
        Route::put('/gestiones/{gestion}',[GestionesController::class,'actualizar'])->whereNumber('gestion')->name('gestiones.actualizar');
        Route::get('/gestiones/archivos',[ArchivoGestionesController::class,'indice'])->name('gestiones.archivos');
        Route::post('/gestiones/archivos/{anio}',[ArchivoGestionesController::class,'archivar'])->whereNumber('anio')->name('gestiones.archivar');
        Route::get('/gestiones/{gestion}',[GestionesController::class,'detalle'])->whereNumber('gestion')->name('gestiones.detalle');
        Route::post('/gestiones/{gestion}/seguimiento',[GestionesController::class,'seguimiento'])->whereNumber('gestion')->name('gestiones.seguimiento');
        Route::post('/gestiones/{gestion}/cerrar',[GestionesController::class,'cerrar'])->whereNumber('gestion')->name('gestiones.cerrar');
        Route::get('/catalogos/{recurso}',[CatalogosController::class,'indice'])->name('catalogos.indice');
        // Enlaces del port anterior que aún pueden estar guardados en marcadores.
        Route::redirect('/circunscripciones','/');
        Route::redirect('/circunscripciones/gestiones/nueva','/gestiones/nueva');
        Route::redirect('/recursos/gestiones','/gestiones');
        Route::redirect('/recursos/capturas','/gestiones');
    });
});
