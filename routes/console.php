<?php

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

Artisan::command('biblioteca:instalar', function (): int {
    if (config('hashing.driver') === 'argon2id' && ! in_array('argon2id', password_algos(), true)) {
        $this->error('Esta configuración requiere PHP con soporte para Argon2id.');
        return Command::FAILURE;
    }
    if (blank(config('app.key')) && $this->callSilent('key:generate', ['--force' => true]) !== 0) {
        $this->error('Revisa los permisos de escritura de .env y la línea APP_KEY=.');
        return Command::FAILURE;
    }
    if (blank(config('jwt.secret')) && $this->callSilent('jwt:secret', ['--force' => true]) !== 0) {
        $this->error('Revisa los permisos de escritura de .env y la línea JWT_SECRET=.');
        return Command::FAILURE;
    }

    return Command::SUCCESS;
})->purpose('Prepara las claves de la API.');
