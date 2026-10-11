<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;
use SingraWorks\LaravelAsaas\AsaasServiceProvider;
use Spatie\LaravelData\LaravelDataServiceProvider;

abstract class TestCase extends Orchestra
{
    public const string SANDBOX = 'https://api-sandbox.asaas.com/v3';

    public const string PRODUCTION = 'https://api.asaas.com/v3';

    public const string SANDBOX_KEY = '$aact_hmlg_000000000000000000000000000000000000000000000000';

    public const string PRODUCTION_KEY = '$aact_prod_000000000000000000000000000000000000000000000000';

    public const string WEBHOOK_TOKEN = 'whsec_test_0123456789abcdef0123456789abcdef';

    public const string TENANT_B_TOKEN = 'whsec_tenant_b_0123456789abcdef0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * The decoded JSON of a fixture under tests/Fixtures.
     *
     * @return array<string, mixed>
     */
    final public static function fixture(string $name): array
    {
        /** @var array<string, mixed> */
        return json_decode((string) file_get_contents(__DIR__.'/Fixtures/'.$name.'.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param Application $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [LaravelDataServiceProvider::class, AsaasServiceProvider::class];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testbench');
        $app['config']->set('database.connections.testbench', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $app['config']->set('asaas.api_key', self::SANDBOX_KEY);
        $app['config']->set('asaas.user_agent', 'laravel-asaas-tests/1.0');
        $app['config']->set('asaas.webhooks.token', self::WEBHOOK_TOKEN);
        $app['config']->set('asaas.accounts', [
            'tenant-a' => ['api_key' => self::PRODUCTION_KEY],
            'tenant-b' => ['api_key' => self::SANDBOX_KEY, 'webhook_token' => self::TENANT_B_TOKEN],
            'explicit' => ['api_key' => 'legacy-key-without-prefix', 'environment' => 'production'],
        ]);
    }
}
