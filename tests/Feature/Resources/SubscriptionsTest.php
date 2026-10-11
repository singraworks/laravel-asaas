<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Data\Callback;
use SingraWorks\LaravelAsaas\Data\CreateSubscription;
use SingraWorks\LaravelAsaas\Data\Discount;
use SingraWorks\LaravelAsaas\Data\Fine;
use SingraWorks\LaravelAsaas\Data\Interest;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\Payment;
use SingraWorks\LaravelAsaas\Data\SplitRequest;
use SingraWorks\LaravelAsaas\Data\Subscription;
use SingraWorks\LaravelAsaas\Data\SubscriptionFilters;
use SingraWorks\LaravelAsaas\Data\SubscriptionSplit;
use SingraWorks\LaravelAsaas\Data\UpdateSubscription;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use SingraWorks\LaravelAsaas\Enums\SubscriptionCycle;
use SingraWorks\LaravelAsaas\Enums\SubscriptionSplitDisabledReason;
use SingraWorks\LaravelAsaas\Enums\SubscriptionSplitStatus;
use SingraWorks\LaravelAsaas\Enums\SubscriptionStatus;
use SingraWorks\LaravelAsaas\Enums\ValueType;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Resources\Resource;
use SingraWorks\LaravelAsaas\Resources\Subscriptions;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(
    Subscriptions::class,
    Resource::class,
    AsaasClient::class,
    Subscription::class,
    SubscriptionSplit::class,
    CreateSubscription::class,
    UpdateSubscription::class,
    SubscriptionFilters::class,
);

/**
 * @param list<array<string, mixed>> $data
 * @return array<string, mixed>
 */
function subscriptionPage(array $data, int $offset = 0, bool $hasMore = false): array
{
    return ['object' => 'list', 'hasMore' => $hasMore, 'totalCount' => count($data), 'limit' => 100, 'offset' => $offset, 'data' => $data];
}

it('creates a subscription, sending dates and nested objects as Asaas expects them', function (): void {
    Http::fake([TestCase::SANDBOX.'/subscriptions' => Http::response(TestCase::fixture('subscription'))]);

    $subscription = Asaas::subscriptions()->create(new CreateSubscription(
        customer: 'cus_0T1mdomVMi39',
        billingType: BillingType::Pix,
        value: 49.9,
        nextDueDate: new DateTimeImmutable('2026-11-10'),
        cycle: SubscriptionCycle::Monthly,
        description: 'Pro plan',
        endDate: new DateTimeImmutable('2027-10-10'),
        maxPayments: 12,
        externalReference: 'plan-pro-42',
        discount: new Discount(value: 5, type: ValueType::Fixed, dueDateLimitDays: 0),
        interest: new Interest(value: 1),
        fine: new Fine(value: 2),
        split: [new SplitRequest(walletId: '7bafd95a-e783-4a62-9be1-23999af742c6', fixedValue: 10)],
        callback: new Callback(successUrl: 'https://example.com/thanks'),
    ));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === TestCase::SANDBOX.'/subscriptions'
        && $request->data() === [
            'customer' => 'cus_0T1mdomVMi39',
            'billingType' => 'PIX',
            'value' => 49.9,
            'nextDueDate' => '2026-11-10',
            'cycle' => 'MONTHLY',
            'description' => 'Pro plan',
            'endDate' => '2027-10-10',
            'maxPayments' => 12,
            'externalReference' => 'plan-pro-42',
            'discount' => ['value' => 5.0, 'type' => 'FIXED', 'dueDateLimitDays' => 0],
            'interest' => ['value' => 1.0],
            'fine' => ['value' => 2.0],
            'split' => [['walletId' => '7bafd95a-e783-4a62-9be1-23999af742c6', 'fixedValue' => 10.0]],
            'callback' => ['successUrl' => 'https://example.com/thanks'],
        ]);

    expect($subscription->id)->toBe('sub_VXJBYgP2u0eO');
});

it('reads a subscription in full, dates in São Paulo time', function (): void {
    Http::fake([TestCase::SANDBOX.'/subscriptions/sub_VXJBYgP2u0eO' => Http::response(TestCase::fixture('subscription'))]);

    $subscription = Asaas::subscriptions()->find('sub_VXJBYgP2u0eO');

    expect($subscription->dateCreated->format('Y-m-d'))->toBe('2026-10-11')
        ->and($subscription->nextDueDate->format('Y-m-d'))->toBe('2026-11-10')
        ->and($subscription->nextDueDate->getTimezone()->getName())->toBe('America/Sao_Paulo')
        ->and($subscription->endDate)->toBeNull()
        ->and($subscription->customer)->toBe('cus_0T1mdomVMi39')
        ->and($subscription->billingType)->toBe(BillingType::Pix)
        ->and($subscription->cycle)->toBe(SubscriptionCycle::Monthly)
        ->and($subscription->value)->toBe(49.9)
        ->and($subscription->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->description)->toBe('Pro plan')
        ->and($subscription->maxPayments)->toBe(12)
        ->and($subscription->externalReference)->toBe('plan-pro-42')
        ->and($subscription->paymentLink)->toBeNull()
        ->and($subscription->discount->value)->toBe(5.0)
        ->and($subscription->discount->type)->toBe(ValueType::Fixed)
        ->and($subscription->fine->value)->toBe(2.0)
        ->and($subscription->interest->value)->toBe(1.0)
        ->and($subscription->deleted)->toBeFalse()
        ->and($subscription->split)->toHaveCount(1)
        ->and($subscription->split[0])->toBeInstanceOf(SubscriptionSplit::class)
        ->and($subscription->split[0]->status)->toBe(SubscriptionSplitStatus::Active)
        ->and($subscription->split[0]->fixedValue)->toBe(10.0)
        ->and($subscription->split[0]->description)->toBe('Partner');
});

it('reads a disabled split with its reason, and a subscription with an end date', function (): void {
    Http::fake([TestCase::SANDBOX.'/subscriptions/sub_1' => Http::response([
        ...TestCase::fixture('subscription'),
        'endDate' => '2027-10-10',
        'status' => 'EXPIRED',
        'split' => [['walletId' => 'w_1', 'percentualValue' => 10, 'status' => 'DISABLED', 'disabledReason' => 'VALUE_DIVERGENCE']],
    ])]);

    $subscription = Asaas::subscriptions()->find('sub_1');

    expect($subscription->endDate->format('Y-m-d'))->toBe('2027-10-10')
        ->and($subscription->status)->toBe(SubscriptionStatus::Expired)
        ->and($subscription->split[0]->status)->toBe(SubscriptionSplitStatus::Disabled)
        ->and($subscription->split[0]->disabledReason)->toBe(SubscriptionSplitDisabledReason::ValueDivergence)
        ->and($subscription->split[0]->percentualValue)->toBe(10.0);
});

it('sends only what an update sets', function (): void {
    Http::fake([TestCase::SANDBOX.'/subscriptions/sub_1' => Http::response(TestCase::fixture('subscription'))]);

    Asaas::subscriptions()->update('sub_1', new UpdateSubscription(
        value: 59.9,
        nextDueDate: new DateTimeImmutable('2026-12-10'),
        status: SubscriptionStatus::Inactive,
        updatePendingPayments: true,
    ));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === TestCase::SANDBOX.'/subscriptions/sub_1'
        && $request->data() === ['value' => 59.9, 'nextDueDate' => '2026-12-10', 'status' => 'INACTIVE', 'updatePendingPayments' => true]);
});

it('deletes a subscription', function (): void {
    Http::fake([TestCase::SANDBOX.'/subscriptions/sub_1' => Http::response(['deleted' => true, 'id' => 'sub_1'])]);

    Asaas::subscriptions()->delete('sub_1');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE' && $request->url() === TestCase::SANDBOX.'/subscriptions/sub_1');
});

it('lists the payments a subscription generated, by status when asked', function (): void {
    Http::fake([TestCase::SANDBOX.'/subscriptions/sub_1/payments*' => Http::response(subscriptionPage([TestCase::fixture('payment')]))]);

    $page = Asaas::subscriptions()->payments('sub_1');
    Asaas::subscriptions()->payments('sub_1', PaymentStatus::Overdue, limit: 20, offset: 40);

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->method() === 'GET' && $request->url() === TestCase::SANDBOX.'/subscriptions/sub_1/payments?offset=0',
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/subscriptions/sub_1/payments?offset=40&status=OVERDUE&limit=20',
    ]);

    expect($page)->toBeInstanceOf(Page::class)
        ->and($page->items[0])->toBeInstanceOf(Payment::class);
});

it('lists one page, with booleans spelled out as Asaas reads them', function (): void {
    Http::fake([TestCase::SANDBOX.'/subscriptions*' => Http::response(subscriptionPage([TestCase::fixture('subscription')]))]);

    $page = Asaas::subscriptions()->list(new SubscriptionFilters(
        customer: 'cus_1',
        billingType: BillingType::Boleto,
        status: SubscriptionStatus::Active,
        includeDeleted: true,
        deletedOnly: false,
    ), limit: 10);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === TestCase::SANDBOX.'/subscriptions?customer=cus_1&billingType=BOLETO&status=ACTIVE&includeDeleted=true&deletedOnly=false&offset=0&limit=10');

    expect($page->items[0])->toBeInstanceOf(Subscription::class)
        ->and($page->totalCount)->toBe(1);
});

it('walks every page lazily through a cursor', function (): void {
    $subscription = static fn (string $id): array => ['id' => $id] + TestCase::fixture('subscription');

    Http::fake([TestCase::SANDBOX.'/subscriptions*' => Http::sequence()
        ->push(subscriptionPage([$subscription('sub_1'), $subscription('sub_2')], 0, true))
        ->push(subscriptionPage([$subscription('sub_3')], 100)),
    ]);

    $ids = Asaas::subscriptions()->cursor()->map(fn (Subscription $subscription): string => $subscription->id)->all();

    expect($ids)->toBe(['sub_1', 'sub_2', 'sub_3']);

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/subscriptions?offset=0&limit=100',
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/subscriptions?offset=100&limit=100',
    ]);
});
