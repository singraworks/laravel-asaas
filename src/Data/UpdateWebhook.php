<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SensitiveParameter;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Enums\SendType;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The body of `PUT /webhooks/{id}`; only what is set goes out. Setting
 * `interrupted` to false resumes a paused queue.
 */
final class UpdateWebhook extends Data
{
    /**
     * @param list<EventType>|Optional $events
     */
    public function __construct(
        public string|Optional $name = new Optional,
        public string|Optional $url = new Optional,
        public string|Optional $email = new Optional,
        public array|Optional $events = new Optional,
        #[SensitiveParameter]
        public string|Optional $authToken = new Optional,
        public SendType|Optional $sendType = new Optional,
        public bool|Optional $enabled = new Optional,
        public bool|Optional $interrupted = new Optional,
        public int|Optional $apiVersion = new Optional,
    ) {}
}
