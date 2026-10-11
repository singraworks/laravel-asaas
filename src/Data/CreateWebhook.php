<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SensitiveParameter;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Enums\SendType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The body of `POST /webhooks`. `authToken` is the secret Asaas will echo
 * in the `asaas-access-token` header; give it the same value as
 * `asaas.webhooks.token`, 32 to 255 characters, no whitespace.
 */
final class CreateWebhook extends Data
{
    /**
     * @param list<EventType> $events
     */
    public function __construct(
        public string $name,
        public string $url,
        public string $email,
        public array $events,
        #[SensitiveParameter]
        public string|Optional $authToken = new Optional,
        public SendType $sendType = SendType::Sequentially,
        public bool $enabled = true,
        public bool $interrupted = false,
        public int|Optional $apiVersion = new Optional,
    ) {}
}
