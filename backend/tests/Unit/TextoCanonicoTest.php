<?php

namespace Tests\Unit;

use App\Firma\TextoCanonico;
use PHPUnit\Framework\TestCase;

class TextoCanonicoTest extends TestCase
{
    public function test_sorts_object_keys_recursively_without_escaping_unicode_or_slashes(): void
    {
        $datos = [
            'puesto' => 'Desarrollador',
            'detalles' => [
                'experiencia' => '3 años',
                'area' => 'Backend/API',
            ],
        ];
        $mismosDatos = [
            'detalles' => [
                'area' => 'Backend/API',
                'experiencia' => '3 años',
            ],
            'puesto' => 'Desarrollador',
        ];

        $this->assertSame(
            '{"detalles":{"area":"Backend/API","experiencia":"3 años"},"puesto":"Desarrollador"}',
            TextoCanonico::serializar($datos),
        );
        $this->assertSame(TextoCanonico::serializar($datos), TextoCanonico::serializar($mismosDatos));
    }

    public function test_preserves_list_order(): void
    {
        $this->assertSame(
            '["z","a","m"]',
            TextoCanonico::serializar(['z', 'a', 'm']),
        );
    }
}
