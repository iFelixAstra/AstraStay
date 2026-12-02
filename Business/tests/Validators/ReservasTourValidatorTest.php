<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\ReservasTourValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReservasTourValidatorTest extends TestCase
{
    private ReservasTourValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ReservasTourValidator();
    }

    public function testAcceptsValidTourReservation(): void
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

    public function testAcceptsEmptyPartialUpdate(): void
    {
        self::assertSame([], $this->validator->validate([], true));
    }

    public function testRejectsMissingRequiredFields(): void
    {
        $errors = $this->validator->validate([]);

        self::assertArrayHasKey('id_reserva_hospedaje', $errors);
        self::assertArrayHasKey('id_salida', $errors);
        self::assertArrayHasKey('cantidad_personas', $errors);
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
            'reserva cero' => ['id_reserva_hospedaje', 0],
            'reserva negativa' => ['id_reserva_hospedaje', -1],
            'reserva no entera' => ['id_reserva_hospedaje', 'abc'],
            'salida cero' => ['id_salida', 0],
            'salida negativa' => ['id_salida', -1],
            'salida no entera' => ['id_salida', 'abc'],
            'personas cero' => ['cantidad_personas', 0],
            'personas negativas' => ['cantidad_personas', -2],
            'personas no enteras' => ['cantidad_personas', 'abc'],
        ];
    }

    private function validReservation(): array
    {
        return [
            'id_reserva_hospedaje' => 1,
            'id_salida' => 2,
            'cantidad_personas' => 3,
        ];
    }
}
