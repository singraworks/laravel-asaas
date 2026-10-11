<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Events;

use SingraWorks\LaravelAsaas\Enums\WebhookRejection;

/**
 * Dispatched for every delivery the webhook endpoint refuses, before the
 * 401 or 400 goes out. Nothing of the body is kept: until the token checks
 * out it could come from anyone. Asaas retries a refused delivery and
 * pauses the webhook after 15 failures in a row, so a listener that alerts
 * on `WrongToken` or `UnknownAccount` hears of it first; anyone can post to
 * the endpoint, so throttle what it sends.
 */
final readonly class WebhookRejected
{
    /**
     * @param null|string $account the account label from the endpoint's URL, null for the bare path
     * @param null|string $ip the caller's address as the request reports it
     */
    public function __construct(
        public WebhookRejection $reason,
        public ?string $account,
        public ?string $ip,
    ) {}
}
