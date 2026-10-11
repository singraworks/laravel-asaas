<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Events;

use SingraWorks\LaravelAsaas\Data\Webhook;
use SingraWorks\LaravelAsaas\Webhooks\WebhookIssue;

/**
 * Dispatched by `asaas:webhook:check` when the webhook that should post to
 * the endpoint is missing or cannot deliver. Listen to alert someone: the
 * deliveries it holds back never reach the endpoint, so nothing else in
 * the application sees them.
 */
final readonly class WebhookUnhealthy
{
    /**
     * @param null|string $account the named account checked, null for the default
     * @param null|Webhook $webhook the webhook as Asaas has it, null when there is none for the URL
     * @param non-empty-list<WebhookIssue> $issues
     */
    public function __construct(
        public string $url,
        public ?string $account,
        public ?Webhook $webhook,
        public array $issues,
    ) {}
}
