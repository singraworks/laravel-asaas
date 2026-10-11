<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use LogicException;
use SingraWorks\LaravelAsaas\AccountResolver;

/**
 * A value in `config/asaas.php` the package cannot work with.
 */
final class InvalidConfiguration extends LogicException implements AsaasException
{
    public static function accountResolver(mixed $value): self
    {
        return new self(sprintf(
            'asaas.account_resolver must name a class implementing %s; got %s.',
            AccountResolver::class,
            is_string($value) ? $value : get_debug_type($value),
        ));
    }
}
