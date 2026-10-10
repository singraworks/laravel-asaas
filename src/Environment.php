<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas;

use SensitiveParameter;
use SingraWorks\LaravelAsaas\Exceptions\InvalidApiKey;

/**
 * The two Asaas deployments. Keys and base URLs come in matching pairs, and
 * Asaas rejects a request whose key belongs to the other one.
 */
enum Environment: string
{
    case Production = 'production';
    case Sandbox = 'sandbox';

    /**
     * Reads the environment off the key's prefix.
     *
     * @throws InvalidApiKey when the prefix is not one Asaas issues
     */
    public static function fromApiKey(#[SensitiveParameter] string $apiKey): self
    {
        foreach (self::cases() as $environment) {
            if (str_starts_with($apiKey, $environment->keyPrefix())) {
                return $environment;
            }
        }

        throw InvalidApiKey::unrecognisedPrefix();
    }

    public function baseUrl(): string
    {
        return match ($this) {
            self::Production => 'https://api.asaas.com/v3',
            self::Sandbox => 'https://api-sandbox.asaas.com/v3',
        };
    }

    public function keyPrefix(): string
    {
        return match ($this) {
            self::Production => '$aact_prod_',
            self::Sandbox => '$aact_hmlg_',
        };
    }

    /**
     * Whether a key may be used against this environment: its prefix names
     * this environment, or names none, as some older keys do.
     */
    public function accepts(#[SensitiveParameter] string $apiKey): bool
    {
        return array_all(
            self::cases(),
            fn (Environment $environment): bool => $environment === $this || ! str_starts_with($apiKey, $environment->keyPrefix()),
        );
    }
}
