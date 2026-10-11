<?php

declare(strict_types=1);

/*
 * The webhook receiver the delivery e2e test exposes to Asaas: the package,
 * booted as a Laravel application, behind PHP's built-in server, with its
 * inbox in the SQLite file DB_DATABASE names and the sync queue. Every event
 * a listener receives is appended, as one JSON line, to the file
 * ASAAS_E2E_EVENTS names, where the test reads it back.
 *
 *     php -S 127.0.0.1:8000 tests/E2E/Support/receiver.php
 */

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Orchestra\Testbench\Foundation\Application;
use SingraWorks\LaravelAsaas\AsaasServiceProvider;
use SingraWorks\LaravelAsaas\Events\WebhookReceived;
use Spatie\LaravelData\LaravelDataServiceProvider;

require __DIR__.'/../../../vendor/autoload.php';

// The built-in server hands the environment to getenv() only; env() reads $_ENV and $_SERVER.
foreach (['APP_KEY', 'APP_URL', 'CACHE_STORE', 'DB_CONNECTION', 'DB_DATABASE', 'QUEUE_CONNECTION', 'ASAAS_API_KEY', 'ASAAS_WEBHOOK_TOKEN'] as $name) {
    $value = getenv($name);

    if ($value !== false) {
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}

$app = Application::create(
    basePath: __DIR__.'/../../../vendor/orchestra/testbench-core/laravel',
    options: ['extra' => ['providers' => [LaravelDataServiceProvider::class, AsaasServiceProvider::class]]],
);

// Cheap once the table exists; the built-in server serves one request at a time.
$app->make(ConsoleKernel::class)->call('migrate', ['--path' => __DIR__.'/../../../database/migrations', '--realpath' => true, '--force' => true]);

$app->make(Dispatcher::class)->listen(WebhookReceived::class, static function (WebhookReceived $received): void {
    $events = getenv('ASAAS_E2E_EVENTS');

    if (! is_string($events) || $events === '') {
        return;
    }

    file_put_contents($events, json_encode([
        'id' => $received->webhook->id,
        'event' => $received->webhook->event,
        'account' => $received->webhook->account,
        'payload' => $received->webhook->payload,
    ], JSON_THROW_ON_ERROR).PHP_EOL, FILE_APPEND | LOCK_EX);
});

$kernel = $app->make(Kernel::class);
$request = Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
