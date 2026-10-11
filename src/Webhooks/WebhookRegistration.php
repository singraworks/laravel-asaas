<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

use SensitiveParameter;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Enums\SendType;

/**
 * What `Webhooks::register()` needs: where Asaas should post, the secret
 * it should echo, and which events. Without `events`, `EventType::defaults()`.
 */
final readonly class WebhookRegistration
{
    /**
     * @param null|list<EventType> $events
     */
    public function __construct(
        public string $url,
        public string $email,
        #[SensitiveParameter]
        public string $authToken,
        public string $name,
        public ?array $events = null,
        public SendType $sendType = SendType::Sequentially,
    ) {}
}
