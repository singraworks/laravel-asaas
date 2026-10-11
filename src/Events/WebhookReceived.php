<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Events;

use SingraWorks\LaravelAsaas\Webhooks\WebhookEvent;

/**
 * Dispatched once for every event the webhook endpoint accepts, after it
 * has been checked and before Asaas gets its 200. Listeners that do real
 * work should queue; Asaas retries anything slow.
 */
final readonly class WebhookReceived
{
    public function __construct(public WebhookEvent $webhook) {}
}
