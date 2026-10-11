<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * Where the customer goes after paying through the invoice page.
 */
final class Callback extends Data
{
    public function __construct(
        public string $successUrl,
        public bool|Optional $autoRedirect = new Optional,
    ) {}
}
