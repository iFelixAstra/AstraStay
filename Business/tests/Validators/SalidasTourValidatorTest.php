<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\SalidasTourValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SalidasTourValidatorTest extends TestCase
{
    private SalidasTourValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new SalidasTourValidator();
    }

    public function testAcceptsValidTourDeparture(): void
    {
        self::assertSame([], $this->validator->validate($this->validDeparture()));
    }

    public function testAcceptsValidPartialUpdate(): void
    {
        self::assertSame(
            [],
            $this->validator->validate(['cupo_total' => 20], true)
        );
    }

    public function testAcceptsDepartureWithoutOptionalState(): void
    {
        $data = $this->validDeparture();
        unset($data['estado']);

        self::assertSame([], $this->validator->validate($data));
    }

    public function testRejectsStartDateInThePast(): void
    {
        $data = $this->validDeparture();
        $data['fecha_hora_inicio'] = '2020-01-01 10:00:00';
        $data['fecha_hora_fin'] = '2020-01-01 12:00:00';

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey('fecha_hora_inicio', $errors);
    }

    public function testRejectsEndDateBeforeStartDate(): void
    {
        $data = $this->validDeparture();
        $data['fecha_hora_inicio'] = '2099-01-01 12:00:00';
        $data['fecha_hora_fin'] = '2099-01-01 10:00:00';

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey('fecha_hora_fin', $errors);
    }

    public function testRejectsEqualStartAndEndDates(): void
    {
        $data = $this->validDeparture();
        $data['fecha_hora_inicio'] = '2099-01-01 10:00:00';
        $data['fecha_hora_fin'] = '2099-01-01 10:00:00';

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey('fecha_hora_fin', $errors);
    }

    #[DataProvider('invalidDepartureProvider')]
    public function testRejectsInvalidDepartureData(string $field, mixed $value): void
    {
        $data = $this->validDeparture();
        $data[$field] = $value;

        $errors = $this->validator->validate($data);

        self::assertArrayHasKey($field, $errors);
    }

    public static function invalidDepartureProvider(): array
    {
        return [
            'tour no positivo' => ['id_tour', 0],
            'tour no entero' => ['id_tour', 'abc'],
            'inicio vacío' => ['fecha_hora_inicio', ''],
            'inicio inválido' => ['fecha_hora_inicio', 'fecha incorrecta'],
            'fin vacío' => ['fecha_hora_fin', ''],
            'fin inválido' => ['fecha_hora_fin', 'fecha incorrecta'],
            'cupo cero' => ['cupo_total', 0],
            'cupo negativo' => ['cupo_total', -5],
            'cupo no entero' => ['cupo_total', 'abc'],
            'estado inválido' => ['estado', 'activo'],
        ];
    }

    private function validDeparture(): array
    {
        return [
            'id_tour' => 1,
            'fecha_hora_inicio' => '2099-01-01 10:00:00',
            'fecha_hora_fin' => '2099-01-01 12:00:00',
            'cupo_total' => 15,
            'estado' => 'programada',
        ];
    }
}
