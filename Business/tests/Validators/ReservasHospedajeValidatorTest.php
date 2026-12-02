<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\ReservasHospedajeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReservasHospedajeValidatorTest extends TestCase
{
    private ReservasHospedajeValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ReservasHospedajeValidator();
    }

    public function testAcceptsValidReservation(): void
    {
        self::assertSame([], $this->validator->validate($this->validReservation()));
    }

    public function testAcceptsValidPartialUpdate(): void
    {
        self::assertSame(
            [],
            $this->validator->validate(['cantidad_personas' => 3], true)
        );
    }

    public function testAcceptsNullObservations(): void
    {
        $data = $this->validReservation();
        $data['observaciones'] = null;

        self::assertSame([], $this->validator->validate($data));
    }

    public function testRejectsMissingRequiredFields(): void
    {
        $errors = $this->validator->validate([]);

        foreach ([
            'id_usuario',
            'id_habitacion',
            'fecha_entrada',
            'fecha_salida',
            'cantidad_personas',
            'precio_total'
        ] as $field) {
            self::assertArrayHasKey($field, $errors);
        }
    }

    public function testRejectsPastEntryDate(): void
    {
        $data = $this->validReservation();
        $data['fecha_entrada'] = '2020-01-01';
        $data['fecha_salida'] = '2020-01-05';

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey('fecha_entrada', $errors);
    }

    public function testRejectsExitDateBeforeEntryDate(): void
    {
        $data = $this->validReservation();
        $data['fecha_entrada'] = '2099-01-10';
        $data['fecha_salida'] = '2099-01-05';

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey('fecha_salida', $errors);
    }

    public function testRejectsEqualEntryAndExitDates(): void
    {
        $data = $this->validReservation();
        $data['fecha_entrada'] = '2099-01-10';
        $data['fecha_salida'] = '2099-01-10';

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey('fecha_salida', $errors);
    }

    #[DataProvider('invalidReservationProvider')]
    public function testRejectsInvalidReservationData(string $field, mixed $value): void
    {
        $data = $this->validReservation();
        $data[$field] = $value;

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey($field, $errors);
    }

    public static function invalidReservationProvider(): array
    {
        return [
            'usuario no positivo' => ['id_usuario', 0],
            'usuario no entero' => ['id_usuario', 'abc'],
            'habitación no positiva' => ['id_habitacion', 0],
            'habitación no entera' => ['id_habitacion', 'abc'],
            'entrada vacía' => ['fecha_entrada', ''],
            'entrada con formato incorrecto' => ['fecha_entrada', '01/01/2099'],
            'entrada inexistente' => ['fecha_entrada', '2099-02-30'],
            'salida vacía' => ['fecha_salida', ''],
            'salida con formato incorrecto' => ['fecha_salida', '01/05/2099'],
            'salida inexistente' => ['fecha_salida', '2099-02-30'],
            'personas cero' => ['cantidad_personas', 0],
            'personas negativas' => ['cantidad_personas', -1],
            'personas no enteras' => ['cantidad_personas', 'abc'],
            'precio negativo' => ['precio_total', -100],
            'precio no numérico' => ['precio_total', 'abc'],
            'observaciones no válidas' => ['observaciones', 123],
        ];
    }

    private function validReservation(): array
    {
        return [
            'id_usuario' => 1,
            'id_habitacion' => 2,
            'fecha_entrada' => '2099-01-10',
            'fecha_salida' => '2099-01-15',
            'cantidad_personas' => 2,
            'precio_total' => 75000,
            'observaciones' => 'Llegaremos por la tarde.',
        ];
    }
}
