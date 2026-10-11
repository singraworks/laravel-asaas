<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use Spatie\LaravelData\Data;

/**
 * How much of a refund one split carries, by the split's id.
 */
final class SplitRefund extends Data
{
    public function __construct(
        public string $id,
        public float $value,
    ) {}
}
