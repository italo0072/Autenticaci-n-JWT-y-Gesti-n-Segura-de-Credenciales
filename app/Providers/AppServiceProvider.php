<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Http\Parser\AuthHeaders;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make('tymon.jwt.parser')->setChain([new AuthHeaders()]);

        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $key = is_string($email) ? Str::lower($email) : '';

            return [
                Limit::perMinute(30)->by('ip|'.$request->ip()),
                Limit::perMinute(6)->by('login|'.$request->ip().'|'.hash('sha256', $key)),
            ];
        });
    }
}
