<?php
use Illuminate\Database\Migrations\Migration;
return new class extends Migration {
    public function up(): void {} // Compatibilidad con el registro de migraciones del port anterior.
    public function down(): void { throw new RuntimeException('No se revierten datos heredados.'); }
};
