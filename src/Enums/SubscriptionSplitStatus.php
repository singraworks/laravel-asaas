<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

enum SubscriptionSplitStatus: string
{
    case Active = 'ACTIVE';
    case Disabled = 'DISABLED';
}
