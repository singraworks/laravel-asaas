<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use InvalidArgumentException;
use SingraWorks\LaravelAsaas\Environment;

/**
 * Thrown before any request leaves, when the key cannot work where it is
 * about to be used.
 */
final class InvalidApiKey extends InvalidArgumentException implements AsaasException
{
    public static function unrecognisedPrefix(): self
    {
        return new self('The Asaas API key does not start with "$aact_prod_" or "$aact_hmlg_", so its environment must be named explicitly.');
    }

    public static function wrongEnvironment(Environment $environment): self
    {
        return new self(sprintf('The Asaas API key belongs to another environment, not %s.', $environment->value));
    }

    public static function missing(): self
    {
        return new self('No Asaas API key is configured. Set ASAAS_API_KEY or pass one to withApiKey().');
    }
}
