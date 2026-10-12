<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use InvalidArgumentException;

final class UnknownAccount extends InvalidArgumentException implements AsaasException
{
    public static function named(string $name): self
    {
        return new self(sprintf('No Asaas account named "%s": the AccountResolver in asaas.account_resolver does not know it.', $name));
    }
}
