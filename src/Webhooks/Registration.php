<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

use SingraWorks\LaravelAsaas\Data\Webhook;

/**
 * The outcome of `Webhooks::register()`: the webhook as Asaas now holds it,
 * and whether it was created or an existing one was brought up to date.
 */
final readonly class Registration
{
    public function __construct(
        public Webhook $webhook,
        public bool $created,
    ) {}
}
