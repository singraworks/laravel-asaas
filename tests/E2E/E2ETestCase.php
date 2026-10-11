<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests\E2E;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;
use SingraWorks\LaravelAsaas\AsaasServiceProvider;
use SingraWorks\LaravelAsaas\Environment;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use Spatie\LaravelData\LaravelDataServiceProvider;

/**
 * Tests that call the real Asaas sandbox. They run only through
 * `composer test:e2e`: without a key the suite skips, and a key that is
 * not a sandbox key stops it before any request leaves.
 */
abstract class E2ETestCase extends Orchestra
{
    public const string API_KEY_VARIABLE = 'ASAAS_SANDBOX_API_KEY';

    /**
     * The digitable line of a boleto the sandbox can pay: one issued from
     * the sandbox panel, since a boleto the API issues may wait a long time
     * to be registered with the banking network. A line is spent once paid.
     */
    public const string BILL_LINE_VARIABLE = 'ASAAS_E2E_BILL_IDENTIFICATION_FIELD';

    /**
     * Customers a test created, deleted once it finishes so the sandbox
     * does not pile up. A test that deletes its own customer restores it
     * or removes the id from here.
     *
     * @var list<string>
     */
    protected array $customers = [];

    protected function setUp(): void
    {
        $apiKey = $this->apiKey();

        if ($apiKey === null) {
            $this->markTestSkipped(self::API_KEY_VARIABLE.' is not set; export a sandbox key to run the e2e suite.');
        }

        if (! str_starts_with($apiKey, Environment::Sandbox->keyPrefix())) {
            self::fail(self::API_KEY_VARIABLE.' is not a sandbox key; the e2e suite never runs against production.');
        }

        parent::setUp();
    }

    protected function tearDown(): void
    {
        foreach ($this->customers as $id) {
            Asaas::customers()->delete($id);
        }

        parent::tearDown();
    }

    /**
     * A tag that marks a record as this suite's work in the sandbox panel.
     */
    protected static function reference(): string
    {
        return 'e2e-'.date('Ymd-His').'-'.bin2hex(random_bytes(2));
    }

    /**
     * The boleto to pay, or null when none is given.
     */
    protected static function billIdentificationField(): ?string
    {
        $line = getenv(self::BILL_LINE_VARIABLE);

        return is_string($line) && mb_trim($line) !== '' ? mb_trim($line) : null;
    }

    /**
     * @param Application $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [LaravelDataServiceProvider::class, AsaasServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('asaas.api_key', $this->apiKey());
        $app['config']->set('asaas.environment', Environment::Sandbox->value);
        $app['config']->set('asaas.user_agent', 'laravel-asaas-e2e/1.0');
    }

    private function apiKey(): ?string
    {
        $apiKey = getenv(self::API_KEY_VARIABLE);

        return is_string($apiKey) && $apiKey !== '' ? $apiKey : null;
    }
}
