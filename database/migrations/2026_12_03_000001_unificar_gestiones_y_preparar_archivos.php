<?php

use App\Servicios\Gestiones\PrepararBaseGestiones;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public $withinTransaction = false;

    public function up(): void
    {
        app(PrepararBaseGestiones::class)->ejecutar();
    }

    public function down(): void
    {
        throw new RuntimeException('No se revierte automáticamente una unificación de expedientes. Restaure un respaldo verificado.');
    }
};
