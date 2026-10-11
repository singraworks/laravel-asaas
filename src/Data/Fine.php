<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SingraWorks\LaravelAsaas\Enums\ValueType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The fine for paying after the due date. Asaas returns only the value.
 */
final class Fine extends Data
{
    public function __construct(
        public float $value,
        public ValueType|Optional|null $type = new Optional,
    ) {}
}
