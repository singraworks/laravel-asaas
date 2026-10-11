<?php

declare(strict_types=1);

use SingraWorks\BrFields\Documents\Cpf;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Data\CreateCustomer;
use SingraWorks\LaravelAsaas\Data\CreateSubscription;
use SingraWorks\LaravelAsaas\Data\Discount;
use SingraWorks\LaravelAsaas\Data\PaymentFilters;
use SingraWorks\LaravelAsaas\Data\SubscriptionFilters;
use SingraWorks\LaravelAsaas\Data\UpdateSubscription;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use SingraWorks\LaravelAsaas\Enums\SubscriptionCycle;
use SingraWorks\LaravelAsaas\Enums\SubscriptionStatus;
use SingraWorks\LaravelAsaas\Enums\ValueType;
use SingraWorks\LaravelAsaas\Facades\Asaas;

it('takes a Pix subscription through its life, with the payments it generates', function (): void {
    $reference = self::reference();

    $customer = Asaas::customers()->create(new CreateCustomer(name: 'E2E '.$reference, cpfCnpj: Cpf::generate(), notificationDisabled: true));
    $this->customers[] = $customer->id;

    $firstDueDate = new DateTimeImmutable('+7 days', new DateTimeZone(AsaasClient::TIMEZONE));

    $created = Asaas::subscriptions()->create(new CreateSubscription(
        customer: $customer->id,
        billingType: BillingType::Pix,
        value: 10.5,
        nextDueDate: $firstDueDate,
        cycle: SubscriptionCycle::Monthly,
        description: 'E2E '.$reference,
        maxPayments: 3,
        externalReference: $reference,
        discount: new Discount(value: 1, type: ValueType::Fixed, dueDateLimitDays: 0),
    ));

    expect($created->id)->toStartWith('sub_')
        ->and($created->customer)->toBe($customer->id)
        ->and($created->billingType)->toBe(BillingType::Pix)
        ->and($created->cycle)->toBe(SubscriptionCycle::Monthly)
        ->and($created->status)->toBe(SubscriptionStatus::Active)
        ->and($created->value)->toBe(10.5)
        ->and($created->maxPayments)->toBe(3)
        ->and($created->externalReference)->toBe($reference)
        ->and($created->discount->value)->toBe(1.0)
        ->and($created->deleted)->toBeFalse();

    expect(Asaas::subscriptions()->find($created->id)->id)->toBe($created->id);

    $page = Asaas::subscriptions()->list(new SubscriptionFilters(externalReference: $reference));

    expect($page)->toHaveCount(1)
        ->and($page->items[0]->id)->toBe($created->id);

    // Asaas generates each payment 40 days before it is due, so one due in a week exists already.
    $payments = Asaas::subscriptions()->payments($created->id);

    expect($payments)->toHaveCount(1)
        ->and($payments->items[0]->subscription)->toBe($created->id)
        ->and($payments->items[0]->dueDate->format('Y-m-d'))->toBe($firstDueDate->format('Y-m-d'))
        ->and($payments->items[0]->value)->toBe(10.5);

    $paymentId = $payments->items[0]->id;

    expect(Asaas::subscriptions()->payments($created->id, PaymentStatus::Received))->toHaveCount(0)
        ->and(Asaas::subscriptions()->payments($created->id, limit: 1)->limit)->toBe(1)
        ->and(Asaas::payments()->list(new PaymentFilters(subscription: $created->id))->items[0]->id)->toBe($paymentId);

    $updated = Asaas::subscriptions()->update($created->id, new UpdateSubscription(
        value: 12,
        description: 'E2E '.$reference.' (updated)',
        updatePendingPayments: true,
    ));

    expect($updated->value)->toBe(12.0)
        ->and($updated->description)->toBe('E2E '.$reference.' (updated)')
        ->and(Asaas::payments()->find($paymentId)->value)->toBe(12.0);

    $inactive = Asaas::subscriptions()->update($created->id, new UpdateSubscription(status: SubscriptionStatus::Inactive));

    // Pausing keeps the payments already generated.
    expect($inactive->status)->toBe(SubscriptionStatus::Inactive)
        ->and(Asaas::payments()->list(new PaymentFilters(subscription: $created->id)))->toHaveCount(1);

    Asaas::subscriptions()->delete($created->id);

    expect(Asaas::subscriptions()->list(new SubscriptionFilters(externalReference: $reference)))->toHaveCount(0);

    $deleted = Asaas::subscriptions()->list(new SubscriptionFilters(externalReference: $reference, deletedOnly: true));

    expect($deleted)->toHaveCount(1)
        ->and($deleted->items[0]->deleted)->toBeTrue()
        ->and($deleted->items[0]->status)->toBe(SubscriptionStatus::Inactive);

    // Removing it takes the pending payment it generated along.
    expect(Asaas::payments()->list(new PaymentFilters(subscription: $created->id)))->toHaveCount(0);
});
