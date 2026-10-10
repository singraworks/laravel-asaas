<?php

declare(strict_types=1);

use SingraWorks\LaravelAsaas\AsaasServiceProvider;

it('is registered with the application', function (): void {
    expect(app()->getProvider(AsaasServiceProvider::class))->toBeInstanceOf(AsaasServiceProvider::class);
});
