<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    public function test_registro_login_perfil_y_revocacion_del_token_actual(): void
    {
        $credentials = ['email' => 'Ana@Example.test', 'password' => 'Lectura-de-prueba-42'];
        $this->api('POST', '/api/auth/register', ['name' => 'Ana'] + $credentials)
            ->assertCreated()->assertJsonPath('data.email', 'ana@example.test')->assertJsonMissingPath('data.password');
        $this->assertTrue(Hash::check($credentials['password'], User::firstOrFail()->password));

        $login = $this->api('POST', '/api/auth/login', $credentials)->assertOk()
            ->assertJsonPath('token_type', 'Bearer')->assertJsonPath('expires_in', 3600);
        $token = $login->json('access_token');
        $otherToken = $this->api('POST', '/api/auth/login', $credentials)->assertOk()->json('access_token');
        $this->assertCount(3, explode('.', $token));
        $this->assertCount(0, $login->headers->getCookies());
        $this->api('GET', '/api/auth/me', token: $token)->assertOk()->assertJsonPath('data.name', 'Ana');
        $this->api('POST', '/api/auth/logout', token: $token)->assertNoContent();
        $this->api('GET', '/api/books', token: $token)->assertUnauthorized();
        $this->api('GET', '/api/auth/me', token: $token)->assertUnauthorized();
        $this->api('GET', '/api/auth/me', token: $otherToken)->assertOk();
        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_registro_valida_correo_y_contrasena_y_rechaza_duplicados(): void
    {
        $this->api('POST', '/api/auth/register', ['email' => 'incorrecto', 'password' => '123'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password']);
        User::factory()->create(['email' => 'ana@example.test']);
        $this->api('POST', '/api/auth/register', [
            'name' => 'Ana', 'email' => 'ANA@example.test', 'password' => 'Lectura-de-prueba-42',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->api('POST', '/api/auth/login', ['email' => 'ana@example.test', 'password' => 'incorrecta'])
            ->assertUnauthorized()->assertJsonMissingPath('access_token');
    }

    public function test_rechaza_token_invalido_vencido_o_enviado_por_url(): void
    {
        $token = $this->tokenFor(User::factory()->create());
        $this->api('GET', '/api/auth/me', token: 'invalido')->assertUnauthorized();
        $this->api('GET', '/api/auth/me?token='.urlencode($token))->assertUnauthorized();
        $this->travel(61)->minutes();
        $this->api('GET', '/api/auth/me', token: $token)->assertUnauthorized();
    }

    public function test_registro_con_invitacion_configurada(): void
    {
        config(['auth.registration_code' => $code = bin2hex(random_bytes(16))]);
        $data = ['name' => 'Ana', 'email' => 'ana@example.test', 'password' => 'Lectura-de-prueba-42'];
        $this->api('POST', '/api/auth/register', $data)->assertForbidden();
        $this->api('POST', '/api/auth/register', $data + ['invitation_code' => $code])
            ->assertCreated()->assertJsonMissingPath('data.invitation_code');
    }

    public function test_limita_los_intentos_de_login(): void
    {
        $data = ['email' => 'ana@example.test', 'password' => 'incorrecta'];
        for ($i = 0; $i < 6; $i++) {
            $this->api('POST', '/api/auth/login', $data)->assertUnauthorized();
        }
        $this->api('POST', '/api/auth/login', $data)->assertTooManyRequests();
    }

    #[DataProvider('rutasProtegidas')]
    public function test_una_ruta_protegida_exige_token(string $method, string $url): void
    {
        $this->api($method, $url)->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer');
    }

    public static function rutasProtegidas(): array
    {
        return [
            ['GET', '/api/auth/me'], ['POST', '/api/auth/logout'],
            ['GET', '/api/books'], ['POST', '/api/books'], ['GET', '/api/books/1'],
            ['PUT', '/api/books/1'], ['PATCH', '/api/books/1'], ['DELETE', '/api/books/1'],
            ['GET', '/api/loans'], ['POST', '/api/loans'], ['GET', '/api/loans/1'],
            ['PATCH', '/api/loans/1/return'],
        ];
    }
}
