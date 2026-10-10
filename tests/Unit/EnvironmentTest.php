<?php

declare(strict_types=1);

use SingraWorks\LaravelAsaas\Environment;
use SingraWorks\LaravelAsaas\Exceptions\InvalidApiKey;

mutates(Environment::class);

it('pairs each environment with its base URL and key prefix', function (): void {
    expect(Environment::Production->baseUrl())->toBe('https://api.asaas.com/v3')
        ->and(Environment::Production->keyPrefix())->toBe('$aact_prod_')
        ->and(Environment::Sandbox->baseUrl())->toBe('https://api-sandbox.asaas.com/v3')
        ->and(Environment::Sandbox->keyPrefix())->toBe('$aact_hmlg_');
});

it('reads the environment off the key prefix', function (): void {
    expect(Environment::fromApiKey('$aact_prod_abc'))->toBe(Environment::Production)
        ->and(Environment::fromApiKey('$aact_hmlg_abc'))->toBe(Environment::Sandbox);
});

it('rejects a key with no known prefix', function (): void {
    expect(fn (): Environment => Environment::fromApiKey('aact_prod_abc'))->toThrow(InvalidApiKey::class);
});

it("accepts its own keys and unprefixed ones, never the other environment's", function (): void {
    expect(Environment::Sandbox->accepts('$aact_hmlg_abc'))->toBeTrue()
        ->and(Environment::Sandbox->accepts('legacy'))->toBeTrue()
        ->and(Environment::Sandbox->accepts('$aact_prod_abc'))->toBeFalse()
        ->and(Environment::Production->accepts('$aact_hmlg_abc'))->toBeFalse();
});
