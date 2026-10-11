<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Enums\SendType;
use SingraWorks\LaravelAsaas\Support\EnumList;
use SingraWorks\LaravelAsaas\Webhooks\WebhookIssue;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Data;

/**
 * A webhook as Asaas keeps it: where to post, which events, and how the
 * queue is doing. `interrupted` means Asaas paused the queue after too
 * many failed deliveries; `issues()` lists all that is wrong with it.
 */
final class Webhook extends Data
{
    /**
     * @param list<EventType> $events
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $url,
        public string $email,
        public bool $enabled,
        public bool $interrupted,
        public SendType $sendType,
        #[WithCast(EnumList::class, EventType::class)]
        public array $events = [],
        public bool $hasAuthToken = false,
        public int $apiVersion = 3,
        public int $penalizedRequestsCount = 0,
    ) {}

    /**
     * What keeps this webhook from delivering, worst first; empty when
     * nothing does.
     *
     * @return list<WebhookIssue>
     */
    public function issues(): array
    {
        return array_values(array_filter([
            $this->hasAuthToken ? null : WebhookIssue::NoAuthToken,
            $this->enabled ? null : WebhookIssue::Disabled,
            $this->interrupted ? WebhookIssue::Interrupted : null,
            $this->penalizedRequestsCount > 0 ? WebhookIssue::Penalized : null,
        ]));
    }
}
