<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The body of `POST /payments/{id}/refund`. Without `value` Asaas refunds
 * the whole payment.
 */
final class RefundPayment extends Data
{
    /**
     * @param list<SplitRefund>|Optional $splitRefunds
     */
    public function __construct(
        public float|Optional $value = new Optional,
        public string|Optional $description = new Optional,
        #[DataCollectionOf(SplitRefund::class)]
        public array|Optional $splitRefunds = new Optional,
    ) {}
}
