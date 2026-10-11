<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\SubscriptionStatus;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The filters `GET /subscriptions` accepts. Removed subscriptions are left
 * out unless `includeDeleted` or `deletedOnly` asks for them.
 */
final class SubscriptionFilters extends Data
{
    public function __construct(
        public string|Optional $customer = new Optional,
        public string|Optional $customerGroupName = new Optional,
        public BillingType|Optional $billingType = new Optional,
        public SubscriptionStatus|Optional $status = new Optional,
        public string|Optional $externalReference = new Optional,
        public bool|Optional $includeDeleted = new Optional,
        public bool|Optional $deletedOnly = new Optional,
    ) {}
}
