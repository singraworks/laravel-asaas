<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SingraWorks\LaravelAsaas\Enums\SubscriptionSplitDisabledReason;
use SingraWorks\LaravelAsaas\Enums\SubscriptionSplitStatus;
use Spatie\LaravelData\Data;

/**
 * A split a subscription copies onto every payment it generates. Asaas
 * disables it, with a reason, when the wallet can no longer receive.
 */
final class SubscriptionSplit extends Data
{
    public function __construct(
        public string $walletId,
        public SubscriptionSplitStatus $status,
        public ?float $fixedValue = null,
        public ?float $percentualValue = null,
        public ?string $externalReference = null,
        public ?string $description = null,
        public ?SubscriptionSplitDisabledReason $disabledReason = null,
    ) {}
}
