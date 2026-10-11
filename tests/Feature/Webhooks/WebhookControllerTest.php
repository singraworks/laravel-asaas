<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;
use SingraWorks\LaravelAsaas\Account;
use SingraWorks\LaravelAsaas\AccountResolver;
use SingraWorks\LaravelAsaas\ConfigAccountResolver;
use SingraWorks\LaravelAsaas\Data\Bill;
use SingraWorks\LaravelAsaas\Data\Payment;
use SingraWorks\LaravelAsaas\Data\Subscription;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\BillStatus;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use SingraWorks\LaravelAsaas\Enums\WebhookRejection;
use SingraWorks\LaravelAsaas\Enums\WebhookStatus;
use SingraWorks\LaravelAsaas\Events\WebhookReceived;
use SingraWorks\LaravelAsaas\Events\WebhookRejected;
use SingraWorks\LaravelAsaas\Exceptions\AsaasException;
use SingraWorks\LaravelAsaas\Exceptions\InvalidWebhook;
use SingraWorks\LaravelAsaas\Exceptions\UnexpectedPayload;
use SingraWorks\LaravelAsaas\Http\Controllers\WebhookController;
use SingraWorks\LaravelAsaas\Jobs\ProcessWebhook;
use SingraWorks\LaravelAsaas\Models\ReceivedWebhook;
use SingraWorks\LaravelAsaas\Tests\Support\InMemoryAccountResolver;
use SingraWorks\LaravelAsaas\Tests\TestCase;
use SingraWorks\LaravelAsaas\Webhooks\Inbox;
use SingraWorks\LaravelAsaas\Webhooks\WebhookEvent;
use SingraWorks\LaravelAsaas\Webhooks\WebhookTokens;

mutates(WebhookController::class, WebhookRejection::class, WebhookRejected::class, Inbox::class, ReceivedWebhook::class, ProcessWebhook::class, WebhookEvent::class, WebhookReceived::class, InvalidWebhook::class, UnexpectedPayload::class, WebhookTokens::class, ConfigAccountResolver::class);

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

it('maps the subscription of a SUBSCRIPTION_* event when asked', function (): void {
    $webhook = WebhookEvent::fromPayload(['id' => 'evt_2', 'event' => 'SUBSCRIPTION_CREATED', 'subscription' => TestCase::fixture('subscription')]);

    expect($webhook->type)->toBe(EventType::SubscriptionCreated)
        ->and($webhook->subscription())->toBeInstanceOf(Subscription::class)
        ->and($webhook->subscription()->id)->toBe('sub_VXJBYgP2u0eO');

    expect(fn (): Subscription => WebhookEvent::fromPayload(TestCase::fixture('webhook-event'))->subscription())
        ->toThrow(UnexpectedPayload::class, 'carries no "subscription" object');
});

it('maps the bill of a BILL_* event when asked', function (): void {
    $webhook = WebhookEvent::fromPayload(['id' => 'evt_3', 'event' => 'BILL_PAID', 'bill' => [...TestCase::fixture('bill'), 'status' => 'PAID']]);

    expect($webhook->type)->toBe(EventType::BillPaid)
        ->and($webhook->bill())->toBeInstanceOf(Bill::class)
        ->and($webhook->bill()->status)->toBe(BillStatus::Paid);

    expect(fn (): Bill => WebhookEvent::fromPayload(TestCase::fixture('webhook-event'))->bill())
        ->toThrow(UnexpectedPayload::class, 'carries no "bill" object');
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

it('acknowledges a redelivery without storing or dispatching it again', function (): void {
    Event::fake();

    deliver(TestCase::fixture('webhook-event'))->assertOk()->assertExactJson(['received' => true]);
    deliver(TestCase::fixture('webhook-event'))->assertOk()->assertExactJson(['received' => true, 'duplicate' => true]);
    deliver(TestCase::fixture('webhook-event'), account: 'tenant-a')->assertOk()->assertExactJson(['received' => true, 'duplicate' => true]);

    Event::assertDispatchedTimes(WebhookReceived::class, 1);
    expect(ReceivedWebhook::query()->count())->toBe(1);
});

it('stores an accepted event before answering, and records that its listeners ran', function (): void {
    Event::fake();

    deliver(TestCase::fixture('webhook-event'), account: 'tenant-a')->assertOk();

    $received = ReceivedWebhook::query()->sole();

    expect($received->event_id)->toBe('evt_05b708f961d739ea7eba7e4db318f621&368604920')
        ->and($received->event)->toBe('PAYMENT_RECEIVED')
        ->and($received->account)->toBe('tenant-a')
        ->and($received->payload)->toEqual(TestCase::fixture('webhook-event'))
        ->and($received->status)->toBe(WebhookStatus::Processed)
        ->and($received->attempts)->toBe(1)
        ->and($received->exception)->toBeNull()
        ->and($received->processed_at)->not->toBeNull();
});

it('stores nothing for a delivery it refuses', function (): void {
    deliver(TestCase::fixture('webhook-event'), token: 'not-the-token')->assertStatus(401);
    deliver(['payment' => ['id' => 'pay_1']])->assertStatus(400);

    expect(ReceivedWebhook::query()->count())->toBe(0);
});

it('still answers 200 when a listener throws under the sync queue, and records the failure', function (): void {
    Exceptions::fake();
    Event::listen(WebhookReceived::class, static function (): never {
        throw new RuntimeException('The order table is locked.');
    });

    deliver(TestCase::fixture('webhook-event'))->assertOk()->assertExactJson(['received' => true]);
    deliver(TestCase::fixture('webhook-event'))->assertOk()->assertExactJson(['received' => true, 'duplicate' => true]);

    $received = ReceivedWebhook::query()->sole();

    expect($received->status)->toBe(WebhookStatus::Failed)
        ->and($received->attempts)->toBe(1)
        ->and($received->exception)->toBe('RuntimeException: The order table is locked.')
        ->and($received->processed_at)->toBeNull();

    Exceptions::assertReported(RuntimeException::class);
});

it('keeps an event the queue cannot take, marked failed and reported', function (): void {
    config()->set('asaas.webhooks.queue.connection', 'nowhere');
    Exceptions::fake();
    Event::fake();

    deliver(TestCase::fixture('webhook-event'))->assertOk()->assertExactJson(['received' => true]);

    $received = ReceivedWebhook::query()->sole();

    expect($received->status)->toBe(WebhookStatus::Failed)
        ->and($received->attempts)->toBe(0)
        ->and($received->exception)->toContain('[nowhere]');

    Event::assertNotDispatched(WebhookReceived::class);
    Exceptions::assertReported(InvalidArgumentException::class);
});

it('queues the event on the configured connection and queue, pending until a worker takes it', function (): void {
    config()->set('asaas.webhooks.queue', ['connection' => 'redis', 'queue' => 'asaas']);
    Queue::fake();

    deliver(TestCase::fixture('webhook-event'))->assertOk();

    $received = ReceivedWebhook::query()->sole();

    expect($received->status)->toBe(WebhookStatus::Pending)
        ->and($received->attempts)->toBe(0);

    Queue::assertPushedOn('asaas', ProcessWebhook::class, fn (ProcessWebhook $job): bool => $job->receivedWebhookId === $received->id && $job->connection === 'redis');
});

it('says why it refused each delivery, through an event, without telling the caller more', function (): void {
    Event::fake();

    deliver(TestCase::fixture('webhook-event'), account: 'nobody')->assertStatus(401)->assertExactJson(['error' => 'The asaas-access-token header does not match.']);
    deliver(TestCase::fixture('webhook-event'), token: null, account: 'tenant-a')->assertStatus(401)->assertExactJson(['error' => 'The asaas-access-token header does not match.']);
    deliver(TestCase::fixture('webhook-event'), token: '')->assertStatus(401);
    deliver(TestCase::fixture('webhook-event'), token: 'not-the-token')->assertStatus(401)->assertExactJson(['error' => 'The asaas-access-token header does not match.']);
    deliver(['id' => 'evt_1'])->assertStatus(400);
    deliver(TestCase::fixture('webhook-event'))->assertOk();

    $rejected = [];
    Event::assertDispatched(WebhookRejected::class, function (WebhookRejected $event) use (&$rejected): bool {
        $rejected[] = [$event->reason, $event->account, $event->ip];

        return true;
    });

    expect($rejected)->toBe([
        [WebhookRejection::UnknownAccount, 'nobody', '127.0.0.1'],
        [WebhookRejection::MissingToken, 'tenant-a', '127.0.0.1'],
        [WebhookRejection::MissingToken, null, '127.0.0.1'],
        [WebhookRejection::WrongToken, null, '127.0.0.1'],
        [WebhookRejection::Malformed, null, '127.0.0.1'],
    ]);
});

it('logs one debug line per delivery on the configured channel', function (): void {
    config()->set('logging.channels.asaas', ['driver' => 'monolog', 'handler' => TestHandler::class]);
    config()->set('asaas.log_channel', 'asaas');
    Event::fake();

    deliver(TestCase::fixture('webhook-event'), account: 'tenant-a')->assertOk();
    deliver(TestCase::fixture('webhook-event'), account: 'tenant-a')->assertOk();
    deliver(TestCase::fixture('webhook-event'), token: 'not-the-token')->assertStatus(401);

    $logger = Log::channel('asaas')->getLogger();
    assert($logger instanceof Logger);
    $handler = $logger->getHandlers()[0];
    assert($handler instanceof TestHandler);

    $records = array_map(static fn (LogRecord $record): array => [$record->level, $record->message, $record->context], $handler->getRecords());

    expect($records)->toBe([
        [Level::Debug, 'Asaas webhook PAYMENT_RECEIVED stored', ['event_id' => 'evt_05b708f961d739ea7eba7e4db318f621&368604920', 'event' => 'PAYMENT_RECEIVED', 'account' => 'tenant-a', 'duplicate' => false]],
        [Level::Debug, 'Asaas webhook PAYMENT_RECEIVED duplicate', ['event_id' => 'evt_05b708f961d739ea7eba7e4db318f621&368604920', 'event' => 'PAYMENT_RECEIVED', 'account' => 'tenant-a', 'duplicate' => true]],
        [Level::Debug, 'Asaas webhook rejected: wrong_token', ['reason' => 'wrong_token', 'account' => null, 'ip' => '127.0.0.1']],
    ]);
});
