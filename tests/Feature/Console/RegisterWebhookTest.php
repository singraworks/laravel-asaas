<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Console\RegisterWebhook;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(RegisterWebhook::class, AsaasClient::class);

/**
 * @return list<string>
 */
function paymentEventNames(): array
{
    return array_values(array_map(
        static fn (EventType $type): string => $type->value,
        array_filter(EventType::cases(), static fn (EventType $type): bool => str_starts_with($type->value, 'PAYMENT_')),
    ));
}

/**
 * @param list<array<string, mixed>> $webhooks
 */
function fakeWebhookList(array $webhooks): void
{
    Http::fake([
        TestCase::SANDBOX.'/webhooks?*' => Http::response([
            'object' => 'list', 'hasMore' => false, 'totalCount' => count($webhooks), 'limit' => 100, 'offset' => 0, 'data' => $webhooks,
        ]),
        TestCase::SANDBOX.'/webhooks' => Http::response(TestCase::fixture('webhook')),
        TestCase::SANDBOX.'/webhooks/*' => Http::response(TestCase::fixture('webhook')),
    ]);
}

it('creates the webhook for the route when Asaas has none for that URL', function (): void {
    fakeWebhookList([]);

    $this->artisan('asaas:webhook', ['--email' => 'ops@example.com'])
        ->expectsOutputToContain('Webhook created on Asaas sandbox.')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === TestCase::SANDBOX.'/webhooks'
        && $request->data() === [
            'name' => config('app.name'),
            'url' => 'http://localhost/asaas/webhook',
            'email' => 'ops@example.com',
            'events' => paymentEventNames(),
            'authToken' => TestCase::WEBHOOK_TOKEN,
            'sendType' => 'SEQUENTIALLY',
            'enabled' => true,
            'interrupted' => false,
        ]);
});

it('updates the webhook Asaas already posts to that URL, and revives it', function (): void {
    fakeWebhookList([
        ['url' => 'https://elsewhere.example.com/hook', 'id' => 'other'] + TestCase::fixture('webhook'),
        ['url' => 'http://localhost/asaas/webhook', 'id' => 'mine', 'enabled' => false, 'interrupted' => true] + TestCase::fixture('webhook'),
    ]);

    $this->artisan('asaas:webhook', ['--email' => 'ops@example.com', '--name' => 'Orders'])
        ->expectsOutputToContain('Webhook updated on Asaas sandbox.')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === TestCase::SANDBOX.'/webhooks/mine'
        && $request->data() === [
            'name' => 'Orders',
            'email' => 'ops@example.com',
            'events' => paymentEventNames(),
            'authToken' => TestCase::WEBHOOK_TOKEN,
            'enabled' => true,
            'interrupted' => false,
        ]);
    Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === TestCase::SANDBOX.'/webhooks');
});

it('takes the URL, the events and the email from options and config', function (): void {
    config()->set('asaas.webhooks.email', 'config@example.com');
    fakeWebhookList([]);

    $this->artisan('asaas:webhook', ['--url' => 'https://tunnel.example.com/asaas/webhook', '--event' => ['PAYMENT_RECEIVED', 'PAYMENT_OVERDUE']])
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request['url'] === 'https://tunnel.example.com/asaas/webhook'
        && $request['email'] === 'config@example.com'
        && $request['events'] === ['PAYMENT_RECEIVED', 'PAYMENT_OVERDUE']);
});

it('asks for the email when it can, and fails without one when it cannot', function (): void {
    fakeWebhookList([]);

    $this->artisan('asaas:webhook')
        ->expectsQuestion('Which email should Asaas write to when deliveries fail?', 'asked@example.com')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request['email'] === 'asked@example.com');

    $this->artisan('asaas:webhook', ['--no-interaction' => true])
        ->expectsOutputToContain('Give an email with --email or ASAAS_WEBHOOK_EMAIL')
        ->assertFailed();
});

it('refuses an event name Asaas does not send', function (): void {
    Http::fake();

    $this->artisan('asaas:webhook', ['--email' => 'ops@example.com', '--event' => ['PAYMENT_PAID']])
        ->expectsOutputToContain('"PAYMENT_PAID" is not an event type Asaas sends.')
        ->assertFailed();

    Http::assertNothingSent();
});

it('refuses to run without a webhook token', function (): void {
    config()->set('asaas.webhooks.token');
    Http::fake();

    $this->artisan('asaas:webhook', ['--email' => 'ops@example.com'])
        ->expectsOutputToContain('Set ASAAS_WEBHOOK_TOKEN first')
        ->assertFailed();

    Http::assertNothingSent();
});
