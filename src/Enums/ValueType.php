<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

/**
 * How a discount or fine `value` is read: as an amount in reais or as a
 * percentage of the payment.
 */
enum ValueType: string
{
    case Fixed = 'FIXED';
    case Percentage = 'PERCENTAGE';
}
