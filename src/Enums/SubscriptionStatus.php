<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

/**
 * Where a subscription stands. `Expired` is reached on its own, past
 * `endDate` or `maxPayments`; an update can only set the other two.
 */
enum SubscriptionStatus: string
{
    case Active = 'ACTIVE';
    case Expired = 'EXPIRED';
    case Inactive = 'INACTIVE';
}
