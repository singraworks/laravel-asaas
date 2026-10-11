<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Illuminate\Log\LogManager;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the package into a Laravel application: merges `config/asaas.php`,
 * publishes it under the `asaas-config` tag, and binds the client built
 * from the default account.
 */
final class AsaasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/asaas.php', 'asaas');

        $this->app->singleton(AsaasClient::class, static function (Application $app): AsaasClient {
            /** @var array{api_key: null|string, environment: null|string, user_agent: string, timeout: int, retry: array{times: int, sleep: int}, log_channel: null|string, accounts: array<string, array{api_key?: null|string, environment?: null|string}>} $config */
            $config = $app->make(Repository::class)->get('asaas');

            $apiKey = $config['api_key'] ?? '';
            $environment = $config['environment'];
            $logChannel = $config['log_channel'];

            return new AsaasClient(
                new Connection(
                    $app->make(Factory::class),
                    $apiKey,
                    $environment === null ? Environment::fromApiKey($apiKey) : Environment::from($environment),
                    $config['user_agent'],
                    $config['timeout'],
                    $config['retry'],
                    $logChannel === null ? null : $app->make(LogManager::class)->channel($logChannel),
                ),
                $config['accounts'],
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/asaas.php' => $this->app->configPath('asaas.php'),
        ], 'asaas-config');
    }
}
