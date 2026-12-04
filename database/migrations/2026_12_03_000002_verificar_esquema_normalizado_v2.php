<?php

use App\Servicios\Gestiones\PrepararBaseGestiones;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public $withinTransaction = false;
    public function up(): void { app(PrepararBaseGestiones::class)->ejecutar(); }
    public function down(): void { throw new RuntimeException('Restaure un respaldo; no se elimina la estructura V2.'); }
};
