<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use SingraWorks\LaravelAsaas\Account;
use SingraWorks\LaravelAsaas\AccountResolver;
use SingraWorks\LaravelAsaas\ConfigAccountResolver;
use SingraWorks\LaravelAsaas\Data\Payment;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use SingraWorks\LaravelAsaas\Events\WebhookReceived;
use SingraWorks\LaravelAsaas\Exceptions\AsaasException;
use SingraWorks\LaravelAsaas\Exceptions\InvalidWebhook;
use SingraWorks\LaravelAsaas\Exceptions\UnexpectedPayload;
use SingraWorks\LaravelAsaas\Tests\Support\InMemoryAccountResolver;
use SingraWorks\LaravelAsaas\Tests\TestCase;
use SingraWorks\LaravelAsaas\Webhooks\WebhookController;
use SingraWorks\LaravelAsaas\Webhooks\WebhookEvent;
use SingraWorks\LaravelAsaas\Webhooks\WebhookTokens;

mutates(WebhookController::class, WebhookEvent::class, WebhookReceived::class, InvalidWebhook::class, UnexpectedPayload::class, WebhookTokens::class, ConfigAccountResolver::class);

/**
 * @param array<string, mixed> $body
 */
function deliver(array $body, ?string $token = TestCase::WEBHOOK_TOKEN, ?string $account = null): TestResponse
{
    $headers = $token === null ? [] : ['asaas-access-token' => $token];

    return test()->postJson(route('asaas.webhook', ['account' => $account]), $body, $headers);
}

it('registers the endpoint at the configured path, with room for an account label', function (): void {
    expect(Route::has('asaas.webhook'))->toBeTrue()
        ->and(route('asaas.webhook', absolute: false))->toBe('/asaas/webhook')
        ->and(route('asaas.webhook', ['account' => 'acme'], absolute: false))->toBe('/asaas/webhook/acme');
});

it('accepts a delivery for a configured account with the shared token, and labels the event', function (): void {
    Event::fake();

    deliver(TestCase::fixture('webhook-event'), account: 'tenant-a')->assertOk();
    deliver(TestCase::fixture('webhook-event'), account: 'nobody')->assertStatus(401);

    Event::assertDispatchedTimes(WebhookReceived::class, 1);
    Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $received): bool => $received->webhook->account === 'tenant-a');
});

it("expects a configured account's own token when it has one", function (): void {
    Event::fake();

    deliver(TestCase::fixture('webhook-event'), token: TestCase::TENANT_B_TOKEN, account: 'tenant-b')->assertOk();
    deliver(TestCase::fixture('webhook-event'), token: TestCase::WEBHOOK_TOKEN, account: 'tenant-b')->assertStatus(401);
    deliver(TestCase::fixture('webhook-event'), token: TestCase::TENANT_B_TOKEN)->assertStatus(401);

    Event::assertDispatchedTimes(WebhookReceived::class, 1);
});

it('lets the application serve accounts, and their tokens, from anywhere', function (): void {
    InMemoryAccountResolver::$accounts = ['acme' => new Account(TestCase::SANDBOX_KEY, webhookToken: 'acme-secret-0123456789abcdef0123456789')];
    config()->set('asaas.account_resolver', InMemoryAccountResolver::class);
    app()->forgetInstance(AccountResolver::class);
    Event::fake();

    deliver(TestCase::fixture('webhook-event'), token: 'acme-secret-0123456789abcdef0123456789', account: 'acme')->assertOk();
    deliver(TestCase::fixture('webhook-event'), token: TestCase::WEBHOOK_TOKEN, account: 'acme')->assertStatus(401);
    deliver(TestCase::fixture('webhook-event'), token: TestCase::WEBHOOK_TOKEN, account: 'tenant-a')->assertStatus(401);
    deliver(TestCase::fixture('webhook-event'), token: TestCase::WEBHOOK_TOKEN)->assertOk();

    Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $received): bool => $received->webhook->account === 'acme');
});

it('refuses every delivery when no token is configured and the account has none', function (): void {
    config()->set('asaas.webhooks.token');
    Event::fake();

    deliver(TestCase::fixture('webhook-event'), token: '')->assertStatus(401);
    deliver(TestCase::fixture('webhook-event'), token: TestCase::WEBHOOK_TOKEN, account: 'tenant-a')->assertStatus(401);
    deliver(TestCase::fixture('webhook-event'), token: TestCase::TENANT_B_TOKEN, account: 'tenant-b')->assertOk();

    Event::assertDispatchedTimes(WebhookReceived::class, 1);
});

it('refuses a delivery whose token is missing or wrong', function (): void {
    Event::fake();

    deliver(TestCase::fixture('webhook-event'), token: null)->assertStatus(401);
    deliver(TestCase::fixture('webhook-event'), token: 'not-the-token')->assertStatus(401);

    Event::assertNotDispatched(WebhookReceived::class);
});

it('refuses a body that is not an Asaas event', function (): void {
    Event::fake();

    deliver(['payment' => ['id' => 'pay_1']])->assertStatus(400)->assertJsonPath('error', fn (string $error): bool => str_contains($error, 'no id or no event name'));
    deliver(['id' => 'evt_1', 'event' => ''])->assertStatus(400);

    Event::assertNotDispatched(WebhookReceived::class);
});

it('acknowledges a valid event and dispatches it, envelope read and payload kept', function (): void {
    Event::fake();

    deliver(TestCase::fixture('webhook-event'))->assertOk()->assertExactJson(['received' => true]);

    Event::assertDispatched(WebhookReceived::class, function (WebhookReceived $received): bool {
        $webhook = $received->webhook;

        expect($webhook->id)->toBe('evt_05b708f961d739ea7eba7e4db318f621&368604920')
            ->and($webhook->event)->toBe('PAYMENT_RECEIVED')
            ->and($webhook->type)->toBe(EventType::PaymentReceived)
            ->and($webhook->dateCreated->format('Y-m-d H:i:s'))->toBe('2026-10-12 16:45:03')
            ->and($webhook->dateCreated->getTimezone()->getName())->toBe('America/Sao_Paulo')
            ->and($webhook->accountId)->toBe('47ed0d25-f9fb-4b35-b23a-d8895caf92b7')
            ->and($webhook->ownerId)->toBeNull()
            ->and($webhook->account)->toBeNull()
            ->and($webhook->payload['payment']['id'])->toBe('pay_080225913252');

        return true;
    });
});

it('maps the payment only when asked, reading past fields the package does not know', function (): void {
    $webhook = WebhookEvent::fromPayload(TestCase::fixture('webhook-event'));

    $payment = $webhook->payment();

    expect($payment)->toBeInstanceOf(Payment::class)
        ->and($payment->id)->toBe('pay_080225913252')
        ->and($payment->status)->toBe(PaymentStatus::Received)
        ->and($payment->billingType)->toBe(BillingType::Pix)
        ->and($payment->paymentDate->format('Y-m-d'))->toBe('2026-10-12')
        ->and($payment->confirmedDate->format('Y-m-d'))->toBe('2026-10-12')
        ->and($payment->lastInvoiceViewedDate->format('Y-m-d H:i:s'))->toBe('2026-10-12 12:54:56')
        ->and($payment->lastInvoiceViewedDate->getTimezone()->getName())->toBe('America/Sao_Paulo')
        ->and($payment->lastBankSlipViewedDate)->toBeNull()
        ->and($payment->split)->toHaveCount(1);
});

it('acknowledges an event it cannot type, and says so when the payment is asked for', function (): void {
    Event::fake();

    deliver(['id' => 'evt_new', 'event' => 'SOMETHING_ASAAS_ADDED', 'dateCreated' => 'not a date', 'account' => 'odd'])->assertOk();

    Event::assertDispatched(WebhookReceived::class, function (WebhookReceived $received): bool {
        expect($received->webhook->type)->toBeNull()
            ->and($received->webhook->event)->toBe('SOMETHING_ASAAS_ADDED')
            ->and($received->webhook->dateCreated)->toBeNull()
            ->and($received->webhook->accountId)->toBeNull();

        expect(fn (): Payment => $received->webhook->payment())->toThrow(UnexpectedPayload::class, 'carries no "payment" object');

        return true;
    });
});

it('acknowledges a payment it cannot read, and reports why when asked', function (): void {
    Event::fake();

    deliver(['id' => 'evt_1', 'event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_1']])->assertOk();

    Event::assertDispatched(WebhookReceived::class, function (WebhookReceived $received): bool {
        try {
            $received->webhook->payment();
        } catch (UnexpectedPayload $unexpectedPayload) {
            expect($unexpectedPayload)->toBeInstanceOf(AsaasException::class)
                ->and($unexpectedPayload->getMessage())->toStartWith('The event\'s "payment" object cannot be read: ')
                ->and($unexpectedPayload->getPrevious())->not->toBeNull();

            return true;
        }

        return false;
    });
});

it('acknowledges a redelivery without dispatching it again', function (): void {
    Event::fake();

    deliver(TestCase::fixture('webhook-event'))->assertOk()->assertExactJson(['received' => true]);
    deliver(TestCase::fixture('webhook-event'))->assertOk()->assertExactJson(['received' => true, 'duplicate' => true]);

    Event::assertDispatchedTimes(WebhookReceived::class, 1);
});

it('dispatches every delivery when deduplication is off', function (): void {
    config()->set('asaas.webhooks.dedupe_ttl', 0);
    Event::fake();

    deliver(TestCase::fixture('webhook-event'))->assertOk();
    deliver(TestCase::fixture('webhook-event'))->assertOk()->assertExactJson(['received' => true]);

    Event::assertDispatchedTimes(WebhookReceived::class, 2);
});
