<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use Illuminate\Http\Client\Response;

/**
 * A 400: a mandatory field is missing or a value is invalid. The message
 * joins every description Asaas sent; `errors()` keeps them apart.
 */
final class ValidationFailed extends RequestFailed
{
    public static function fromBadRequest(Response $response): self
    {
        $errors = self::errorsIn($response);

        $message = $errors === []
            ? 'Asaas rejected the request as invalid.'
            : implode(' ', array_map(static fn (ApiError $error): string => $error->description, $errors));

        return new self($response, $message);
    }

    /**
     * @return list<ApiError>
     */
    public function errors(): array
    {
        return self::errorsIn($this->response);
    }

    /**
     * @return list<ApiError>
     */
    private static function errorsIn(Response $response): array
    {
        $errors = [];

        foreach ((array) $response->json('errors', []) as $error) {
            if (is_array($error) && is_string($error['code'] ?? null) && is_string($error['description'] ?? null)) {
                $errors[] = new ApiError($error['code'], $error['description']);
            }
        }

        return $errors;
    }
}
