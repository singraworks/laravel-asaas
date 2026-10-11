<?php

declare(strict_types=1);

use SingraWorks\BrFields\Documents\Cpf;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Data\CreateCustomer;
use SingraWorks\LaravelAsaas\Data\CreatePayment;
use SingraWorks\LaravelAsaas\Data\Discount;
use SingraWorks\LaravelAsaas\Data\PaymentFilters;
use SingraWorks\LaravelAsaas\Data\ReceiveInCash;
use SingraWorks\LaravelAsaas\Data\UpdatePayment;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use SingraWorks\LaravelAsaas\Enums\ValueType;
use SingraWorks\LaravelAsaas\Facades\Asaas;

it('takes a Pix payment through its life, from creation to restore', function (): void {
    $reference = self::reference();

    $customer = Asaas::customers()->create(new CreateCustomer(name: 'E2E '.$reference, cpfCnpj: Cpf::generate(), notificationDisabled: true));
    $this->customers[] = $customer->id;

    $dueDate = new DateTimeImmutable('+7 days');

    $created = Asaas::payments()->create(new CreatePayment(
        customer: $customer->id,
        billingType: BillingType::Pix,
        value: 10.5,
        dueDate: $dueDate,
        description: 'E2E '.$reference,
        externalReference: $reference,
        discount: new Discount(value: 1, type: ValueType::Fixed, dueDateLimitDays: 0),
    ));

    expect($created->id)->toStartWith('pay_')
        ->and($created->customer)->toBe($customer->id)
        ->and($created->billingType)->toBe(BillingType::Pix)
        ->and($created->status)->toBe(PaymentStatus::Pending)
        ->and($created->value)->toBe(10.5)
        ->and($created->dueDate->format('Y-m-d'))->toBe($dueDate->format('Y-m-d'))
        ->and($created->externalReference)->toBe($reference)
        ->and($created->discount->value)->toBe(1.0)
        ->and($created->discount->type)->toBe(ValueType::Fixed)
        ->and($created->invoiceUrl)->toBeString();

    expect(Asaas::payments()->status($created->id))->toBe(PaymentStatus::Pending);

    $qrCode = Asaas::payments()->pixQrCode($created->id);

    expect($qrCode->payload)->toStartWith('000201')
        ->and($qrCode->encodedImage)->not->toBe('');

    $updated = Asaas::payments()->update($created->id, new UpdatePayment(
        billingType: BillingType::Pix,
        value: 12,
        dueDate: $dueDate->modify('+1 day'),
        description: 'E2E '.$reference.' (updated)',
    ));

    expect($updated->id)->toBe($created->id)
        ->and($updated->value)->toBe(12.0)
        ->and($updated->description)->toBe('E2E '.$reference.' (updated)');

    $page = Asaas::payments()->list(new PaymentFilters(externalReference: $reference));

    expect($page)->toHaveCount(1)
        ->and($page->items[0]->id)->toBe($created->id);

    // Asaas's "today" is São Paulo's: late in the UTC day it rejects a receipt
    // dated by the UTC calendar as being tomorrow.
    $today = new DateTimeImmutable('today', new DateTimeZone(AsaasClient::TIMEZONE));

    $received = Asaas::payments()->receiveInCash($created->id, new ReceiveInCash(paymentDate: $today, value: 12, notifyCustomer: false));

    expect($received->status)->toBe(PaymentStatus::ReceivedInCash);

    $undone = Asaas::payments()->undoReceiveInCash($created->id);

    expect($undone->status)->toBe(PaymentStatus::Pending);

    Asaas::payments()->delete($created->id);

    expect(Asaas::payments()->find($created->id)->deleted)->toBeTrue();

    $restored = Asaas::payments()->restore($created->id);

    expect($restored->id)->toBe($created->id)
        ->and($restored->deleted)->toBeFalse();
});

it('reads the identification field of a boleto', function (): void {
    $reference = self::reference();

    $customer = Asaas::customers()->create(new CreateCustomer(name: 'E2E '.$reference, cpfCnpj: Cpf::generate(), notificationDisabled: true));
    $this->customers[] = $customer->id;

    $payment = Asaas::payments()->create(new CreatePayment(
        customer: $customer->id,
        billingType: BillingType::Boleto,
        value: 25,
        dueDate: new DateTimeImmutable('+7 days'),
        description: 'E2E '.$reference,
        externalReference: $reference,
    ));

    $field = Asaas::payments()->identificationField($payment->id);

    expect($field->identificationField)->toMatch('/^\d{47,48}$/')
        ->and($field->barCode)->toMatch('/^\d{44}$/')
        ->and($field->nossoNumero)->not->toBe('')
        ->and($payment->bankSlipUrl)->toBeString();
});
