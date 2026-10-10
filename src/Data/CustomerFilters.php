<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The filters `GET /customers` accepts. Each one is an exact match on the
 * Asaas side.
 */
final class CustomerFilters extends Data
{
    public function __construct(
        public string|Optional $name = new Optional,
        public string|Optional $email = new Optional,
        public string|Optional $cpfCnpj = new Optional,
        public string|Optional $groupName = new Optional,
        public string|Optional $externalReference = new Optional,
    ) {}
}
