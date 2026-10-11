<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * A share of a payment to send to another Asaas wallet when it is received.
 * Give either `fixedValue` or `percentualValue`; `totalFixedValue` is for
 * installments and covers the whole of them.
 */
final class SplitRequest extends Data
{
    public function __construct(
        public string $walletId,
        public float|Optional $fixedValue = new Optional,
        public float|Optional $percentualValue = new Optional,
        public float|Optional $totalFixedValue = new Optional,
        public string|Optional $externalReference = new Optional,
        public string|Optional $description = new Optional,
    ) {}
}
