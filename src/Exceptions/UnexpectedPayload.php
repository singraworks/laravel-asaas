<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use RuntimeException;
use Throwable;

/**
 * A webhook event whose resource object is missing or cannot be read as the
 * package's type. Raised when a listener asks for the typed object, never
 * while answering Asaas, so a surprise in the payload does not fail the
 * delivery.
 */
final class UnexpectedPayload extends RuntimeException implements AsaasException
{
    public static function missing(string $key): self
    {
        return new self(sprintf('The event carries no "%s" object.', $key));
    }

    public static function unreadable(string $key, Throwable $previous): self
    {
        return new self(sprintf('The event\'s "%s" object cannot be read: %s', $key, $previous->getMessage()), 0, $previous);
    }
}
