<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use Spatie\LaravelData\Data;

/**
 * A split's share of a refund, as Asaas reports it.
 */
final class RefundedSplit extends Data
{
    public function __construct(
        public string $id,
        public float $value,
        public bool $done,
    ) {}
}
