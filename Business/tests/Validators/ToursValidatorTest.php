<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\ToursValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ToursValidatorTest extends TestCase
{
    private ToursValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ToursValidator();
    }

    public function testAcceptsValidTour(): void
    {
        self::assertSame([], $this->validator->validate($this->validTour()));
    }

    public function testAcceptsTourWithoutOptionalFields(): void
    {
        $data = $this->validTour();

        unset($data['descripcion'], $data['edad_minima'], $data['estado']);

        self::assertSame([], $this->validator->validate($data));
    }

    public function testAcceptsNullDescription(): void
    {
        $data = $this->validTour();
        $data['descripcion'] = null;

        self::assertSame([], $this->validator->validate($data));
    }

    public function testAcceptsZeroPriceAndMinimumAge(): void
    {
        $data = $this->validTour();
        $data['precio_persona'] = 0;
        $data['edad_minima'] = 0;

        self::assertSame([], $this->validator->validate($data));
    }

    public function testAcceptsValidPartialUpdate(): void
    {
        self::assertSame(
            [],
            $this->validator->validate(['nombre' => 'Tour actualizado'], true)
        );
    }

    #[DataProvider('invalidTourProvider')]
    public function testRejectsInvalidTourData(string $field, mixed $value): void
    {
        $data = $this->validTour();
        $data[$field] = $value;

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey($field, $errors);
    }

    public static function invalidTourProvider(): array
    {
        return [
            'hospedaje no positivo' => ['id_hospedaje', 0],
            'hospedaje no entero' => ['id_hospedaje', 'abc'],
            'nombre vacío' => ['nombre', ''],
            'nombre demasiado largo' => ['nombre', str_repeat('a', 121)],
            'ubicación vacía' => ['ubicacion', ''],
            'ubicación demasiado larga' => ['ubicacion', str_repeat('a', 151)],
            'duración cero' => ['duracion_minutos', 0],
            'duración negativa' => ['duracion_minutos', -10],
            'duración no entera' => ['duracion_minutos', 'abc'],
            'precio negativo' => ['precio_persona', -1],
            'precio no numérico' => ['precio_persona', 'abc'],
            'descripción demasiado larga' => ['descripcion', str_repeat('a', 1001)],
            'edad negativa' => ['edad_minima', -1],
            'edad no entera' => ['edad_minima', 'abc'],
            'estado inválido' => ['estado', 'pendiente'],
        ];
    }

    private function validTour(): array
    {
        return [
            'id_hospedaje' => 1,
            'nombre' => 'Tour de aventura',
            'descripcion' => 'Recorrido por senderos naturales.',
            'ubicacion' => 'Puerto Viejo, Limón',
            'duracion_minutos' => 120,
            'precio_persona' => 15000,
            'edad_minima' => 12,
            'estado' => 'activo',
        ];
    }
}
