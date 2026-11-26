<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $connection = $this->app['db']->connection();
        if ($connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== 'biblioteca_jwt_test') {
            throw new \RuntimeException('Las pruebas requieren la base MySQL biblioteca_jwt_test.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'jwt.secret' => bin2hex(random_bytes(32)),
            'jwt.ttl' => 60,
            'auth.registration_code' => null,
        ]);
    }

    protected function tokenFor(User $user): string
    {
        return Auth::guard('api')->login($user);
    }

    protected function api(string $method, string $url, array $data = [], ?string $token = null): TestResponse
    {
        Auth::forgetGuards();
        $this->app->make('tymon.jwt')->unsetToken();
        $headers = $token === null ? [] : ['Authorization' => 'Bearer '.$token];

        return $this->json($method, $url, $data, $headers);
    }
}
