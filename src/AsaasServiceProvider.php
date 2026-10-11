<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Routing\Registrar;
use Illuminate\Http\Client\Factory;
use Illuminate\Log\LogManager;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;
use SingraWorks\LaravelAsaas\Console\CheckWebhook;
use SingraWorks\LaravelAsaas\Console\RegisterWebhook;
use SingraWorks\LaravelAsaas\Console\RetryWebhooks;
use SingraWorks\LaravelAsaas\Exceptions\InvalidConfiguration;
use SingraWorks\LaravelAsaas\Http\Controllers\WebhookController;
use SingraWorks\LaravelAsaas\Webhooks\Inbox;
use SingraWorks\LaravelAsaas\Webhooks\WebhookTokens;

/**
 * Wires the package into a Laravel application: merges `config/asaas.php`,
 * publishes it under the `asaas-config` tag and the webhook inbox's
 * migration under `asaas-migrations`, and binds the client built from the
 * default account.
 */
final class AsaasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/asaas.php', 'asaas');

        $this->app->singleton(AccountResolver::class, static function (Application $app): AccountResolver {
            $class = $app->make(Repository::class)->get('asaas.account_resolver', ConfigAccountResolver::class);

            if (! is_string($class) || ! is_a($class, AccountResolver::class, true)) {
                throw InvalidConfiguration::accountResolver($class);
            }

            $resolver = $app->make($class);

            return $resolver instanceof AccountResolver ? $resolver : throw InvalidConfiguration::accountResolver($class);
        });

        $this->app->bind(WebhookController::class, static fn (Application $app): WebhookController => new WebhookController(
            $app->make(WebhookTokens::class),
            $app->make(Inbox::class),
            $app->make(Dispatcher::class),
            self::logger($app),
        ));

        $this->app->singleton(AsaasClient::class, static function (Application $app): AsaasClient {
            /** @var array{api_key: null|string, environment: null|string, user_agent: string, timeout: int, retry: array{times: int, sleep: int}, log_channel: null|string} $config */
            $config = $app->make(Repository::class)->get('asaas');

            $apiKey = $config['api_key'] ?? '';
            $environment = $config['environment'];

            return new AsaasClient(
                new Connection(
                    $app->make(Factory::class),
                    $apiKey,
                    $environment === null ? Environment::fromApiKey($apiKey) : Environment::from($environment),
                    $config['user_agent'],
                    $config['timeout'],
                    $config['retry'],
                    self::logger($app),
                ),
                $app->make(AccountResolver::class),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/asaas.php' => $this->app->configPath('asaas.php'),
        ], 'asaas-config');

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => $this->app->databasePath('migrations'),
        ], 'asaas-migrations');

        $this->registerWebhookRoute();

        if ($this->app->runningInConsole()) {
            $this->commands([RegisterWebhook::class, CheckWebhook::class, RetryWebhooks::class]);
        }
    }

    /**
     * The channel `asaas.log_channel` names, or null to log nothing.
     */
    private static function logger(Application $app): ?LoggerInterface
    {
        $channel = $app->make(Repository::class)->get('asaas.log_channel');

        return is_string($channel) && $channel !== '' ? $app->make(LogManager::class)->channel($channel) : null;
    }

    /**
     * Only with a token: an endpoint anyone could post to is worse than none.
     */
    private function registerWebhookRoute(): void
    {
        /** @var array{token: null|string, path: string, middleware: array<int, string>|string} $webhooks */
        $webhooks = $this->app->make(Repository::class)->get('asaas.webhooks');

        if ($webhooks['token'] === null || $webhooks['token'] === '') {
            return;
        }

        $this->app->make(Registrar::class)
            ->post(mb_rtrim($webhooks['path'], '/').'/{account?}', WebhookController::class)
            ->middleware($webhooks['middleware'])
            ->name('asaas.webhook');
    }
}
