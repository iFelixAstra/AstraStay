<?php

declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\UsuariosValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UsuariosValidatorTest extends TestCase
{
    private UsuariosValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new UsuariosValidator();
    }

    public function testAcceptsValidUser(): void
    {
        self::assertSame(
            [],
            $this->validator->validate($this->validUser())
        );
    }

    public function testAcceptsValidUserUpdate(): void
    {
        self::assertSame(
            [],
            $this->validator->validate([
                'nombre' => 'Nombre Actualizado'
            ], true)
        );
    }

    public function testAcceptsEmptyPasswordDuringUpdate(): void
    {
        self::assertSame(
            [],
            $this->validator->validate([
                'password' => ''
            ], true)
        );
    }

    public function testAcceptsNullOrEmptyPhone(): void
    {
        $data = $this->validUser();
        $data['telefono'] = null;

        self::assertSame([], $this->validator->validate($data));

        $data['telefono'] = '';

        self::assertSame([], $this->validator->validate($data));
    }

    #[DataProvider('invalidNameProvider')]
    public function testRejectsInvalidNames(mixed $name): void
    {
        $data = $this->validUser();
        $data['nombre'] = $name;

        self::assertArrayHasKey(
            'nombre',
            $this->validator->validate($data)
        );
    }

    public static function invalidNameProvider(): array
    {
        return [
            'missing' => [null],
            'empty' => [''],
            'blank' => ['   '],
            'non-text' => [123],
            'too long' => [str_repeat('a', 101)]
        ];
    }

    #[DataProvider('invalidEmailProvider')]
    public function testRejectsInvalidEmails(mixed $email): void
    {
        $data = $this->validUser();
        $data['correo'] = $email;

        self::assertArrayHasKey(
            'correo',
            $this->validator->validate($data)
        );
    }

    public static function invalidEmailProvider(): array
    {
        return [
            'missing' => [null],
            'empty' => [''],
            'invalid format' => ['correo-invalido'],
            'non-text' => [123],
            'too long' => [str_repeat('a', 110) . '@test.com']
        ];
    }

    #[DataProvider('invalidPasswordProvider')]
    public function testRejectsInvalidPasswords(mixed $password): void
    {
        $data = $this->validUser();
        $data['password'] = $password;

        self::assertArrayHasKey(
            'password',
            $this->validator->validate($data)
        );
    }

    public static function invalidPasswordProvider(): array
    {
        return [
            'missing' => [null],
            'empty' => [''],
            'too short' => ['1234567'],
            'non-text' => [123]
        ];
    }

    #[DataProvider('invalidRoleProvider')]
    public function testRejectsInvalidRoles(mixed $role): void
    {
        $data = $this->validUser();
        $data['rol'] = $role;

        self::assertArrayHasKey(
            'rol',
            $this->validator->validate($data)
        );
    }

    public static function invalidRoleProvider(): array
    {
        return [
            'invalid role' => ['supervisor'],
            'empty' => [''],
            'non-text' => [123]
        ];
    }

    public function testRejectsInvalidPhone(): void
    {
        $data = $this->validUser();
        $data['telefono'] = str_repeat('1', 21);

        self::assertArrayHasKey(
            'telefono',
            $this->validator->validate($data)
        );
    }

    public function testRejectsInvalidLastNames(): void
    {
        $data = $this->validUser();
        $data['apellidos'] = str_repeat('a', 151);

        self::assertArrayHasKey(
            'apellidos',
            $this->validator->validate($data)
        );
    }

    public function testRejectsInvalidState(): void
    {
        $data = $this->validUser();
        $data['estado'] = str_repeat('a', 31);

        self::assertArrayHasKey(
            'estado',
            $this->validator->validate($data)
        );
    }

    private function validUser(): array
    {
        return [
            'nombre' => 'Felix',
            'apellidos' => 'Usuario Prueba',
            'correo' => 'felix@example.com',
            'password' => 'Password123',
            'telefono' => '88888888',
            'rol' => 'cliente',
            'estado' => 'activo'
        ];
    }
}
