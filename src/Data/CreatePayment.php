<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * The body of `POST /payments` for a boleto, Pix or undefined payment; card
 * data is not taken here. For installments give `installmentCount` with
 * either `totalValue` or `installmentValue`.
 */
final class CreatePayment extends Data
{
    /**
     * @param list<SplitRequest>|Optional $split
     */
    public function __construct(
        public string $customer,
        public BillingType $billingType,
        public float $value,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable $dueDate,
        public string|Optional $description = new Optional,
        public string|Optional $externalReference = new Optional,
        public int|Optional $daysAfterDueDateToRegistrationCancellation = new Optional,
        public int|Optional $installmentCount = new Optional,
        public float|Optional $totalValue = new Optional,
        public float|Optional $installmentValue = new Optional,
        public Discount|Optional $discount = new Optional,
        public Interest|Optional $interest = new Optional,
        public Fine|Optional $fine = new Optional,
        public bool|Optional $postalService = new Optional,
        #[DataCollectionOf(SplitRequest::class)]
        public array|Optional $split = new Optional,
        public Callback|Optional $callback = new Optional,
        public string|Optional $pixAutomaticAuthorizationId = new Optional,
    ) {}
}
