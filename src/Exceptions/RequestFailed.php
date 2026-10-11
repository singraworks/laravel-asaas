<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

/**
 * Asaas answered with a failure status, or with a success the package could
 * not read. One subclass per documented status, so a caller catches exactly
 * the failure it can handle.
 */
abstract class RequestFailed extends RuntimeException implements AsaasException
{
    final public function __construct(
        public readonly Response $response,
        string $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $response->status(), $previous);
    }

    final public static function fromResponse(Response $response): self
    {
        return match (true) {
            $response->status() === 400 => ValidationFailed::fromBadRequest($response),
            $response->status() === 401 => new Unauthenticated($response, 'Asaas rejected the API key.'),
            $response->status() === 403 => new Forbidden($response, 'Asaas refused the request.'),
            $response->status() === 404 => new NotFound($response, 'Asaas has no such endpoint or object.'),
            $response->status() === 429 => new RateLimited($response, 'Asaas rate limit reached.'),
            $response->serverError() => new ServerError($response, 'Asaas failed to process the request.'),
            default => new UnexpectedResponse($response, sprintf('Asaas answered with status %d.', $response->status())),
        };
    }
}
