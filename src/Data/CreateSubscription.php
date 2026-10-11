<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\SubscriptionCycle;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * The body of `POST /subscriptions`, without a card: a `CreditCard`
 * subscription made this way is paid through the invoice link. `endDate`
 * or `maxPayments` ends it; with neither it runs until removed.
 */
final class CreateSubscription extends Data
{
    /**
     * @param list<SplitRequest>|Optional $split
     */
    public function __construct(
        public string $customer,
        public BillingType $billingType,
        public float $value,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable $nextDueDate,
        public SubscriptionCycle $cycle,
        public string|Optional $description = new Optional,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $endDate = new Optional,
        public int|Optional $maxPayments = new Optional,
        public string|Optional $externalReference = new Optional,
        public Discount|Optional $discount = new Optional,
        public Interest|Optional $interest = new Optional,
        public Fine|Optional $fine = new Optional,
        #[DataCollectionOf(SplitRequest::class)]
        public array|Optional $split = new Optional,
        public Callback|Optional $callback = new Optional,
    ) {}
}
