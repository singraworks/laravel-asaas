<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\Data\CreateWebhook;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\UpdateWebhook;
use SingraWorks\LaravelAsaas\Data\Webhook;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Enums\SendType;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Resources\Webhooks;
use SingraWorks\LaravelAsaas\Tests\TestCase;
use SingraWorks\LaravelAsaas\Webhooks\Registration;
use SingraWorks\LaravelAsaas\Webhooks\WebhookRegistration;

mutates(Webhooks::class, Webhook::class, CreateWebhook::class, UpdateWebhook::class, Registration::class, WebhookRegistration::class);

it('creates a webhook, sending events and send type as their names', function (): void {
    Http::fake([TestCase::SANDBOX.'/webhooks' => Http::response(TestCase::fixture('webhook'))]);

    $webhook = Asaas::webhooks()->create(new CreateWebhook(
        name: 'Orders',
        url: 'https://example.com/asaas/webhook',
        email: 'ops@example.com',
        events: [EventType::PaymentReceived, EventType::PaymentConfirmed],
        authToken: TestCase::WEBHOOK_TOKEN,
    ));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === TestCase::SANDBOX.'/webhooks'
        && $request->data() === [
            'name' => 'Orders',
            'url' => 'https://example.com/asaas/webhook',
            'email' => 'ops@example.com',
            'events' => ['PAYMENT_RECEIVED', 'PAYMENT_CONFIRMED'],
            'authToken' => TestCase::WEBHOOK_TOKEN,
            'sendType' => 'SEQUENTIALLY',
            'enabled' => true,
            'interrupted' => false,
        ]);

    expect($webhook)->toBeInstanceOf(Webhook::class)
        ->and($webhook->id)->toBe('bbf67496-1379-4b6d-a348-fd5fa229f1c')
        ->and($webhook->events)->toBe([EventType::PaymentReceived, EventType::PaymentConfirmed])
        ->and($webhook->sendType)->toBe(SendType::Sequentially)
        ->and($webhook->hasAuthToken)->toBeTrue()
        ->and($webhook->interrupted)->toBeFalse()
        ->and($webhook->penalizedRequestsCount)->toBe(0);
});

it('finds, updates, deletes and lifts the backoff of a webhook', function (): void {
    Http::fake([
        TestCase::SANDBOX.'/webhooks/w_1/removeBackoff' => Http::response(TestCase::fixture('webhook')),
        TestCase::SANDBOX.'/webhooks/w_1' => Http::response(TestCase::fixture('webhook')),
    ]);

    Asaas::webhooks()->find('w_1');
    Asaas::webhooks()->update('w_1', new UpdateWebhook(events: [EventType::PaymentOverdue], interrupted: false));
    Asaas::webhooks()->delete('w_1');
    Asaas::webhooks()->removeBackoff('w_1');

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->method() === 'GET' && $request->url() === TestCase::SANDBOX.'/webhooks/w_1',
        fn (Request $request): bool => $request->method() === 'PUT' && $request->data() === ['events' => ['PAYMENT_OVERDUE'], 'interrupted' => false],
        fn (Request $request): bool => $request->method() === 'DELETE' && $request->url() === TestCase::SANDBOX.'/webhooks/w_1',
        fn (Request $request): bool => $request->method() === 'POST' && $request->url() === TestCase::SANDBOX.'/webhooks/w_1/removeBackoff',
    ]);
});

it('registers a URL once: creating, then updating what it finds there', function (): void {
    Http::fake([
        TestCase::SANDBOX.'/webhooks?*' => Http::sequence()
            ->push(['object' => 'list', 'hasMore' => false, 'totalCount' => 0, 'limit' => 100, 'offset' => 0, 'data' => []])
            ->push(['object' => 'list', 'hasMore' => false, 'totalCount' => 1, 'limit' => 100, 'offset' => 0, 'data' => [TestCase::fixture('webhook')]]),
        TestCase::SANDBOX.'/webhooks' => Http::response(TestCase::fixture('webhook')),
        TestCase::SANDBOX.'/webhooks/*' => Http::response(TestCase::fixture('webhook')),
    ]);

    $registration = new WebhookRegistration(url: 'https://example.com/asaas/webhook', email: 'ops@example.com', authToken: TestCase::WEBHOOK_TOKEN, name: 'Orders');

    $first = Asaas::webhooks()->register($registration);
    $second = Asaas::webhooks()->register($registration);

    expect($first)->toBeInstanceOf(Registration::class)
        ->and($first->created)->toBeTrue()
        ->and($first->webhook)->toBeInstanceOf(Webhook::class)
        ->and($second->created)->toBeFalse();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === TestCase::SANDBOX.'/webhooks'
        && count($request['events']) === count(EventType::payments()));
    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === TestCase::SANDBOX.'/webhooks/bbf67496-1379-4b6d-a348-fd5fa229f1c'
        && $request['enabled'] === true
        && $request['interrupted'] === false);
});

it('lists webhooks one page at a time', function (): void {
    Http::fake([TestCase::SANDBOX.'/webhooks*' => Http::response([
        'object' => 'list', 'hasMore' => false, 'totalCount' => 1, 'limit' => 10, 'offset' => 0, 'data' => [TestCase::fixture('webhook')],
    ])]);

    $page = Asaas::webhooks()->list(limit: 10);

    Http::assertSent(fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/webhooks?offset=0&limit=10');

    expect($page)->toBeInstanceOf(Page::class)
        ->and($page->items[0])->toBeInstanceOf(Webhook::class);
});
