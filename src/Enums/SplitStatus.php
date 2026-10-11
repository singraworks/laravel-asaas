<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

enum SplitStatus: string
{
    case Pending = 'PENDING';
    case Processing = 'PROCESSING';
    case ProcessingRefund = 'PROCESSING_REFUND';
    case AwaitingCredit = 'AWAITING_CREDIT';
    case Cancelled = 'CANCELLED';
    case Done = 'DONE';
    case Refunded = 'REFUNDED';
    case BlockedByValueDivergence = 'BLOCKED_BY_VALUE_DIVERGENCE';
}
