<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use Illuminate\Http\Client\Response;
use Throwable;

/**
 * A status Asaas does not document, or a successful body the package cannot
 * read. Kept apart so it stands out in logs.
 */
final class UnexpectedResponse extends RequestFailed
{
    public static function unmappable(Response $response, Throwable $previous): self
    {
        return new self($response, 'Asaas answered with a body the package cannot read: '.$previous->getMessage(), $previous);
    }
}
