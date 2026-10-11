<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\SubscriptionCycle;
use SingraWorks\LaravelAsaas\Enums\SubscriptionStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * The body of `PUT /subscriptions/{id}`; only what is set is sent. Changes
 * reach the payments generated from now on; `updatePendingPayments` carries
 * them to the pending ones already generated too. `status` takes `Active`
 * or `Inactive`.
 */
final class UpdateSubscription extends Data
{
    /**
     * @param list<SplitRequest>|Optional $split
     */
    public function __construct(
        public BillingType|Optional $billingType = new Optional,
        public float|Optional $value = new Optional,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $nextDueDate = new Optional,
        public SubscriptionCycle|Optional $cycle = new Optional,
        public SubscriptionStatus|Optional $status = new Optional,
        public string|Optional $description = new Optional,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $endDate = new Optional,
        public string|Optional $externalReference = new Optional,
        public Discount|Optional $discount = new Optional,
        public Interest|Optional $interest = new Optional,
        public Fine|Optional $fine = new Optional,
        #[DataCollectionOf(SplitRequest::class)]
        public array|Optional $split = new Optional,
        public Callback|Optional $callback = new Optional,
        public bool|Optional $updatePendingPayments = new Optional,
    ) {}
}
