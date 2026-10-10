<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

/**
 * A 429. Asaas sends `RateLimit-Reset` with the seconds until the window
 * reopens, when the limit is a per-endpoint one.
 */
final class RateLimited extends RequestFailed
{
    public function retryAfter(): ?int
    {
        $reset = $this->response->header('RateLimit-Reset');

        return is_numeric($reset) ? (int) $reset : null;
    }
}
