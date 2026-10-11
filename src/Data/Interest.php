<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use Spatie\LaravelData\Data;

/**
 * Monthly interest, in percent, for paying after the due date.
 */
final class Interest extends Data
{
    public function __construct(
        public float $value,
    ) {}
}
