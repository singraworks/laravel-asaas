<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\SubscriptionCycle;
use SingraWorks\LaravelAsaas\Enums\SubscriptionStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

/**
 * A subscription as Asaas returns it: a template that generates one payment
 * per cycle, 40 days before its due date by default (14 or 7 by account
 * setting). `nextDueDate` is the due date of the next payment still to be
 * generated, so it moves a cycle on as each one is. Fields Asaas leaves out
 * arrive as null.
 */
final class Subscription extends Data
{
    /**
     * @param null|list<SubscriptionSplit> $split
     */
    public function __construct(
        public string $id,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public DateTimeImmutable $dateCreated,
        public string $customer,
        public BillingType $billingType,
        public SubscriptionCycle $cycle,
        public float $value,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public DateTimeImmutable $nextDueDate,
        public SubscriptionStatus $status,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $endDate = null,
        public ?int $maxPayments = null,
        public ?string $description = null,
        public ?string $externalReference = null,
        public ?string $paymentLink = null,
        public ?string $checkoutSession = null,
        public ?Discount $discount = null,
        public ?Fine $fine = null,
        public ?Interest $interest = null,
        #[DataCollectionOf(SubscriptionSplit::class)]
        public ?array $split = null,
        public bool $deleted = false,
    ) {}
}
