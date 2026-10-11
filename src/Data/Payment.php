<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

/**
 * A payment (Asaas's word for a charge) as Asaas returns it. Fields Asaas
 * leaves out arrive as null; `chargeback` and `escrow` are not read yet.
 * The two `last…ViewedDate` fields come in every webhook payload and
 * `confirmedDate` in those of a confirmed payment; on a payment read through
 * the API all three are null.
 */
final class Payment extends Data
{
    /**
     * @param null|list<Split> $split
     * @param null|list<Refund> $refunds
     */
    public function __construct(
        public string $id,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public DateTimeImmutable $dateCreated,
        public string $customer,
        public float $value,
        public float $netValue,
        public BillingType $billingType,
        public PaymentStatus $status,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public DateTimeImmutable $dueDate,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $originalDueDate = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $paymentDate = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $clientPaymentDate = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $creditDate = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $estimatedCreditDate = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $confirmedDate = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d H:i:s', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $lastInvoiceViewedDate = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d H:i:s', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $lastBankSlipViewedDate = null,
        public ?string $subscription = null,
        public ?string $installment = null,
        public ?int $installmentNumber = null,
        public ?string $checkoutSession = null,
        public ?string $paymentLink = null,
        public ?float $originalValue = null,
        public ?float $interestValue = null,
        public ?string $description = null,
        public ?string $externalReference = null,
        public ?string $invoiceUrl = null,
        public ?string $invoiceNumber = null,
        public ?string $bankSlipUrl = null,
        public ?string $nossoNumero = null,
        public ?string $transactionReceiptUrl = null,
        public ?string $pixTransaction = null,
        public ?string $pixQrCodeId = null,
        public ?string $threeDSecureChallengeUrl = null,
        public ?CreditCardSummary $creditCard = null,
        public ?Discount $discount = null,
        public ?Fine $fine = null,
        public ?Interest $interest = null,
        #[DataCollectionOf(Split::class)]
        public ?array $split = null,
        #[DataCollectionOf(Refund::class)]
        public ?array $refunds = null,
        public ?int $daysAfterDueDateToRegistrationCancellation = null,
        public bool $canBePaidAfterDueDate = false,
        public bool $postalService = false,
        public bool $anticipated = false,
        public bool $anticipable = false,
        public bool $deleted = false,
    ) {}
}
