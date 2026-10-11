<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

enum RefundStatus: string
{
    case Pending = 'PENDING';
    case AwaitingCriticalActionAuthorization = 'AWAITING_CRITICAL_ACTION_AUTHORIZATION';
    case AwaitingCustomerExternalAuthorization = 'AWAITING_CUSTOMER_EXTERNAL_AUTHORIZATION';
    case Cancelled = 'CANCELLED';
    case Done = 'DONE';
}
