<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SingraWorks\LaravelAsaas\Enums\SplitCancellationReason;
use SingraWorks\LaravelAsaas\Enums\SplitStatus;
use Spatie\LaravelData\Data;

/**
 * A split as Asaas returns it on a payment. `totalValue` is what will
 * actually move, and may change until the payment is confirmed.
 */
final class Split extends Data
{
    public function __construct(
        public string $id,
        public string $walletId,
        public SplitStatus $status,
        public ?float $fixedValue = null,
        public ?float $percentualValue = null,
        public ?float $totalValue = null,
        public ?SplitCancellationReason $cancellationReason = null,
        public ?string $externalReference = null,
        public ?string $description = null,
    ) {}
}
