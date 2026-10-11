<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

/**
 * Where a bill payment stands. `Pending`, `BankProcessing` and
 * `AwaitingCheckoutRiskAnalysisRequest` are not conclusive; the other four
 * are, and `Failed` comes with `failReasons`.
 */
enum BillStatus: string
{
    case Pending = 'PENDING';
    case BankProcessing = 'BANK_PROCESSING';
    case Paid = 'PAID';
    case Failed = 'FAILED';
    case Cancelled = 'CANCELLED';
    case Refunded = 'REFUNDED';
    case AwaitingCheckoutRiskAnalysisRequest = 'AWAITING_CHECKOUT_RISK_ANALYSIS_REQUEST';

    /**
     * Whether the payment has reached a result: paid, failed, cancelled or
     * refunded. A flow that depends on it should wait while this is false.
     */
    public function isFinal(): bool
    {
        return match ($this) {
            self::Paid, self::Failed, self::Cancelled, self::Refunded => true,
            self::Pending, self::BankProcessing, self::AwaitingCheckoutRiskAnalysisRequest => false,
        };
    }
}
