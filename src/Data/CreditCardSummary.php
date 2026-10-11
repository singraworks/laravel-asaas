<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SingraWorks\LaravelAsaas\Enums\CreditCardBrand;
use Spatie\LaravelData\Data;

/**
 * What Asaas tells about the card a payment was made with: the last four
 * digits, the brand, and the token when tokenization is on.
 */
final class CreditCardSummary extends Data
{
    public function __construct(
        public ?string $creditCardNumber = null,
        public ?CreditCardBrand $creditCardBrand = null,
        public ?string $creditCardToken = null,
    ) {}
}
