<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas;

use SensitiveParameter;

/**
 * What the package needs to act for one Asaas account: its key, which
 * environment the key is for when its prefix does not say, and the secret
 * its webhook deliveries carry. Where these live is the application's
 * business, see `AccountResolver`.
 */
final readonly class Account
{
    /**
     * @param null|Environment $environment null to follow the key's prefix
     * @param null|string $webhookToken null to share `asaas.webhooks.token`
     */
    public function __construct(
        #[SensitiveParameter]
        public string $apiKey,
        public ?Environment $environment = null,
        #[SensitiveParameter]
        public ?string $webhookToken = null,
    ) {}
}
