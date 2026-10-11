<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use LogicException;

/**
 * Thrown before any request leaves, when a sandbox-only action is asked of
 * a production key.
 */
final class SandboxOnly extends LogicException implements AsaasException
{
    public static function inProduction(): self
    {
        return new self('The sandbox actions exist only on api-sandbox.asaas.com; this client holds a production key.');
    }
}
