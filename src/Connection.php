<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;
use SingraWorks\LaravelAsaas\Exceptions\InvalidApiKey;
use SingraWorks\LaravelAsaas\Exceptions\RequestFailed;
use Throwable;

/**
 * One API key against one environment, and the HTTP settings every request
 * from it shares. Resources call `get`, `post`, `put` and `delete` and get
 * a successful response back, or a `RequestFailed` subclass.
 */
final readonly class Connection
{
    /**
     * @param array{times: int, sleep: int} $retry retries for a dropped connection, not for a failed response
     *
     * @throws InvalidApiKey when the key and the environment disagree
     */
    public function __construct(
        private Factory $http,
        #[SensitiveParameter]
        private string $apiKey,
        public Environment $environment,
        private string $userAgent,
        private int $timeout = 15,
        private array $retry = ['times' => 2, 'sleep' => 200],
    ) {
        if ($apiKey === '') {
            throw InvalidApiKey::missing();
        }

        if (! $environment->accepts($apiKey)) {
            throw InvalidApiKey::wrongEnvironment($environment);
        }
    }

    /**
     * The same settings against another key. Without an explicit environment
     * the key's prefix decides.
     */
    public function withApiKey(#[SensitiveParameter] string $apiKey, ?Environment $environment = null): self
    {
        return new self(
            $this->http,
            $apiKey,
            $environment ?? Environment::fromApiKey($apiKey),
            $this->userAgent,
            $this->timeout,
            $this->retry,
        );
    }

    /**
     * @param array<string, mixed> $query
     */
    public function get(string $path, array $query = []): Response
    {
        return $this->settle($this->request()->get($path, $query));
    }

    /**
     * @param array<string, mixed> $body
     */
    public function post(string $path, array $body = []): Response
    {
        return $this->settle($this->request()->post($path, $body));
    }

    /**
     * @param array<string, mixed> $body
     */
    public function put(string $path, array $body): Response
    {
        return $this->settle($this->request()->put($path, $body));
    }

    public function delete(string $path): Response
    {
        return $this->settle($this->request()->delete($path));
    }

    private function request(): PendingRequest
    {
        return $this->http
            ->baseUrl($this->environment->baseUrl())
            ->withHeaders([
                'access_token' => $this->apiKey,
                'User-Agent' => $this->userAgent,
            ])
            ->acceptJson()
            ->timeout($this->timeout)
            ->retry(
                $this->retry['times'],
                $this->retry['sleep'],
                static fn (Throwable $exception): bool => $exception instanceof ConnectionException,
                throw: false,
            );
    }

    private function settle(Response $response): Response
    {
        if ($response->failed()) {
            throw RequestFailed::fromResponse($response);
        }

        return $response;
    }
}
