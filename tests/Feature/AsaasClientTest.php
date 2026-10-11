<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\Account;
use SingraWorks\LaravelAsaas\AccountResolver;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\AsaasServiceProvider;
use SingraWorks\LaravelAsaas\ConfigAccountResolver;
use SingraWorks\LaravelAsaas\Connection;
use SingraWorks\LaravelAsaas\Environment;
use SingraWorks\LaravelAsaas\Exceptions\InvalidApiKey;
use SingraWorks\LaravelAsaas\Exceptions\InvalidConfiguration;
use SingraWorks\LaravelAsaas\Exceptions\ServerError;
use SingraWorks\LaravelAsaas\Exceptions\UnknownAccount;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Tests\Support\InMemoryAccountResolver;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(AsaasClient::class, AsaasServiceProvider::class, Connection::class, ConfigAccountResolver::class);

it('sends the configured key and user agent as headers', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response(TestCase::fixture('customer'))]);

    Asaas::customers()->find('cus_1');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('access_token', TestCase::SANDBOX_KEY)
        && $request->hasHeader('User-Agent', 'laravel-asaas-tests/1.0')
        && $request->hasHeader('Accept', 'application/json'));
});

it('follows the key prefix to the environment by default', function (): void {
    expect(app(AsaasClient::class))->toBeInstanceOf(AsaasClient::class);

    config()->set('asaas.api_key', TestCase::PRODUCTION_KEY);
    app()->forgetInstance(AsaasClient::class);

    Http::fake([TestCase::PRODUCTION.'/customers/cus_1' => Http::response(TestCase::fixture('customer'))]);

    Asaas::customers()->find('cus_1');

    Http::assertSent(fn (Request $request): bool => $request->url() === TestCase::PRODUCTION.'/customers/cus_1');
});

it('honours an explicit environment and refuses a key from the other one', function (): void {
    config()->set('asaas.environment', 'production');
    app()->forgetInstance(AsaasClient::class);

    expect(fn () => app(AsaasClient::class))
        ->toThrow(InvalidApiKey::class, 'belongs to another environment, not production');
});

it('refuses to start without a key', function (): void {
    config()->set('asaas.api_key');
    config()->set('asaas.environment', 'sandbox');

    app()->forgetInstance(AsaasClient::class);

    expect(fn () => app(AsaasClient::class))->toThrow(InvalidApiKey::class, 'No Asaas API key is configured');
});

it('refuses a key without a known prefix when no environment is named', function (): void {
    config()->set('asaas.api_key', 'legacy-key');
    app()->forgetInstance(AsaasClient::class);

    expect(fn () => app(AsaasClient::class))->toThrow(InvalidApiKey::class, 'environment must be named explicitly');
});

it('switches account with withApiKey, keeping the other settings', function (): void {
    Http::fake([TestCase::PRODUCTION.'/customers/cus_1' => Http::response(TestCase::fixture('customer'))]);

    Asaas::withApiKey(TestCase::PRODUCTION_KEY)->customers()->find('cus_1');

    Http::assertSent(fn (Request $request): bool => $request->url() === TestCase::PRODUCTION.'/customers/cus_1'
        && $request->hasHeader('access_token', TestCase::PRODUCTION_KEY)
        && $request->hasHeader('User-Agent', 'laravel-asaas-tests/1.0'));
});

it('lets withApiKey name the environment for a key without a prefix', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response(TestCase::fixture('customer'))]);

    Asaas::withApiKey('legacy-key', Environment::Sandbox)->customers()->find('cus_1');

    Http::assertSent(fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/customers/cus_1'
        && $request->hasHeader('access_token', 'legacy-key'));
});

it('does not touch the default client when switching key', function (): void {
    Http::fake([
        TestCase::PRODUCTION.'/customers/cus_1' => Http::response(TestCase::fixture('customer')),
        TestCase::SANDBOX.'/customers/cus_1' => Http::response(TestCase::fixture('customer')),
    ]);

    Asaas::withApiKey(TestCase::PRODUCTION_KEY)->customers()->find('cus_1');
    Asaas::customers()->find('cus_1');

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->url() === TestCase::PRODUCTION.'/customers/cus_1',
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/customers/cus_1',
    ]);
});

it('resolves a named account from config', function (): void {
    Http::fake([TestCase::PRODUCTION.'/customers/cus_1' => Http::response(TestCase::fixture('customer'))]);

    Asaas::for('tenant-a')->customers()->find('cus_1');
    Asaas::for('explicit')->customers()->find('cus_1');

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->hasHeader('access_token', TestCase::PRODUCTION_KEY),
        fn (Request $request): bool => $request->hasHeader('access_token', 'legacy-key-without-prefix'),
    ]);
});

it('refuses a named account that has no key', function (): void {
    config()->set('asaas.accounts.empty', ['environment' => 'sandbox']);
    app()->forgetInstance(AsaasClient::class);

    expect(fn () => Asaas::for('empty'))->toThrow(InvalidApiKey::class, 'No Asaas API key is configured');
});

it('names the account it cannot find', function (): void {
    expect(fn () => Asaas::for('nobody'))->toThrow(UnknownAccount::class, 'No Asaas account named "nobody"');
});

it('resolves a named account from wherever the application keeps them', function (): void {
    InMemoryAccountResolver::$accounts = ['acme' => new Account('legacy-key-without-prefix', Environment::Production)];
    config()->set('asaas.account_resolver', InMemoryAccountResolver::class);
    app()->forgetInstance(AccountResolver::class);
    app()->forgetInstance(AsaasClient::class);

    Http::fake([TestCase::PRODUCTION.'/customers/cus_1' => Http::response(TestCase::fixture('customer'))]);

    Asaas::for('acme')->customers()->find('cus_1');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('access_token', 'legacy-key-without-prefix'));

    expect(fn () => Asaas::for('tenant-a'))->toThrow(UnknownAccount::class);
});

it('refuses an account resolver that is not one', function (): void {
    config()->set('asaas.account_resolver', stdClass::class);
    app()->forgetInstance(AccountResolver::class);
    app()->forgetInstance(AsaasClient::class);

    expect(fn () => app(AsaasClient::class))
        ->toThrow(InvalidConfiguration::class, 'asaas.account_resolver must name a class implementing SingraWorks\LaravelAsaas\AccountResolver; got stdClass.');

    config()->set('asaas.account_resolver', 42);
    app()->forgetInstance(AccountResolver::class);

    expect(fn () => app(AccountResolver::class))->toThrow(InvalidConfiguration::class, 'got int.');
});

it('retries a dropped connection but not a failed response', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::sequence()
        ->pushFailedConnection()
        ->push(TestCase::fixture('customer')),
    ]);

    expect(Asaas::customers()->find('cus_1')->id)->toBe('cus_000005401844');

    Http::assertSentCount(2);
});

it('does not retry a failed response', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::sequence()
        ->push('', 500)
        ->push(TestCase::fixture('customer')),
    ]);

    expect(fn () => Asaas::customers()->find('cus_1'))->toThrow(ServerError::class);

    Http::assertSentCount(1);
});

it('publishes the config file', function (): void {
    $target = config_path('asaas.php');

    try {
        $this->artisan('vendor:publish', ['--tag' => 'asaas-config'])->assertSuccessful();

        expect(File::isFile($target))->toBeTrue()
            ->and(File::get($target))->toBe(File::get(__DIR__.'/../../config/asaas.php'));
    } finally {
        // A mutated provider may publish a directory here; leave nothing behind either way.
        File::delete($target);
        File::deleteDirectory($target);
    }
});
