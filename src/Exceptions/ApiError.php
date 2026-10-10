<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

/**
 * One entry of the `errors` list Asaas returns with a 400.
 */
final readonly class ApiError
{
    public function __construct(
        public string $code,
        public string $description,
    ) {}
}
