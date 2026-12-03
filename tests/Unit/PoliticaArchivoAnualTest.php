<?php

namespace Tests\Unit;

use App\Servicios\Gestiones\PoliticaArchivoAnual;
use PHPUnit\Framework\TestCase;

class PoliticaArchivoAnualTest extends TestCase
{
    public function test_conserva_dos_anios_en_operacion(): void
    {
        self::assertTrue(PoliticaArchivoAnual::esArchivable(2024,2026));
        self::assertFalse(PoliticaArchivoAnual::esArchivable(2025,2026));
        self::assertFalse(PoliticaArchivoAnual::esArchivable(2026,2026));
        self::assertTrue(PoliticaArchivoAnual::esArchivable(2025,2027));
        self::assertFalse(PoliticaArchivoAnual::esArchivable(2026,2027));
        self::assertTrue(PoliticaArchivoAnual::esArchivable(2026,2028));
    }

    public function test_el_nombre_del_archivo_es_determinista(): void
    {
        self::assertSame('gestiones2025',PoliticaArchivoAnual::tabla(2025));
        $this->expectException(\InvalidArgumentException::class);
        PoliticaArchivoAnual::tabla(0);
    }
}
