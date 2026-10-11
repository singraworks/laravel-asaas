<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use InvalidArgumentException;

/**
 * A request to the webhook endpoint that is not an Asaas event: no `id`
 * or `event` in the body. The endpoint answers it with a 400.
 */
final class InvalidWebhook extends InvalidArgumentException implements AsaasException
{
    public static function malformed(): self
    {
        return new self('The body is not an Asaas event: it has no id or no event name.');
    }
}
