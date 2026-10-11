<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

enum SubscriptionSplitDisabledReason: string
{
    case WalletUnableToReceive = 'WALLET_UNABLE_TO_RECEIVE';
    case ValueDivergence = 'VALUE_DIVERGENCE';
    case WalletRemovedFromOutsideArrangementAllowList = 'WALLET_REMOVED_FROM_OUTSIDE_ARRANGEMENT_ALLOW_LIST';
}
