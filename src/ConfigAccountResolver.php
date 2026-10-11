<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas;

use Illuminate\Contracts\Config\Repository as Config;

/**
 * The accounts named under `asaas.accounts`, each with `api_key` and the
 * optional `environment` and `webhook_token`.
 */
final readonly class ConfigAccountResolver implements AccountResolver
{
    public function __construct(private Config $config) {}

    public function find(string $name): ?Account
    {
        /** @var null|array{api_key?: null|string, environment?: null|string, webhook_token?: null|string} $settings */
        $settings = $this->config->get('asaas.accounts.'.$name);

        if ($settings === null) {
            return null;
        }

        $environment = $settings['environment'] ?? null;

        return new Account(
            $settings['api_key'] ?? '',
            $environment === null ? null : Environment::from($environment),
            $settings['webhook_token'] ?? null,
        );
    }
}
