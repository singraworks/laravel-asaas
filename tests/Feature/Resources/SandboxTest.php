<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use SingraWorks\LaravelAsaas\Exceptions\AsaasException;
use SingraWorks\LaravelAsaas\Exceptions\SandboxOnly;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Resources\Sandbox;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(Sandbox::class, SandboxOnly::class, AsaasClient::class);

it('confirms a payment and forces one overdue, as a customer or a bank would', function (): void {
    Http::fake([
        TestCase::SANDBOX.'/sandbox/payment/pay_1/confirm' => Http::response([...TestCase::fixture('payment'), 'status' => 'RECEIVED']),
        TestCase::SANDBOX.'/sandbox/payment/pay_1/overdue' => Http::response([...TestCase::fixture('payment'), 'status' => 'OVERDUE']),
    ]);

    expect(Asaas::sandbox()->confirmPayment('pay_1')->status)->toBe(PaymentStatus::Received)
        ->and(Asaas::sandbox()->overduePayment('pay_1')->status)->toBe(PaymentStatus::Overdue);

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->method() === 'POST' && $request->url() === TestCase::SANDBOX.'/sandbox/payment/pay_1/confirm',
        fn (Request $request): bool => $request->method() === 'POST' && $request->url() === TestCase::SANDBOX.'/sandbox/payment/pay_1/overdue',
    ]);
});

it('refuses the sandbox actions to a production key, before any request', function (): void {
    Http::fake();

    try {
        Asaas::for('tenant-a')->sandbox();
        $this->fail('A production key got the sandbox actions.');
    } catch (SandboxOnly $sandboxOnly) {
        expect($sandboxOnly)->toBeInstanceOf(AsaasException::class)
            ->and($sandboxOnly->getMessage())->toContain('production key');
    }

    Http::assertNothingSent();
});
