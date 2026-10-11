<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SingraWorks\LaravelAsaas\Enums\ValueType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * A discount for paying early, as sent on a payment and as Asaas returns it.
 * `dueDateLimitDays` counts the days before the due date the discount still
 * applies; 0 means up to the due date itself.
 */
final class Discount extends Data
{
    public function __construct(
        public float $value,
        public ValueType|Optional|null $type = new Optional,
        public int|Optional|null $dueDateLimitDays = new Optional,
    ) {}
}
