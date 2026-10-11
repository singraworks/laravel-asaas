<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use SingraWorks\LaravelAsaas\Exceptions\InvalidApiKey;
use SingraWorks\LaravelAsaas\Exceptions\RequestFailed;
use SingraWorks\LaravelAsaas\Exceptions\UnexpectedResponse;
use Throwable;
use UnexpectedValueException;

/**
 * One API key against one environment, and the HTTP settings every request
 * from it shares. Resources call `get`, `post`, `put` and `delete` with a
 * closure that turns the decoded body into their object, and get that
 * object back, or a `RequestFailed` subclass.
 */
final readonly class Connection
{
    /**
     * @param array{times: int, sleep: int} $retry retries for a dropped connection, not for a failed response
     * @param null|LoggerInterface $logger receives one debug line per request, or nothing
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
        private ?LoggerInterface $logger = null,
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
            $this->logger,
        );
    }

    /**
     * @template T
     *
     * @param array<string, mixed> $query
     * @param Closure(array<string, mixed>): T $map
     * @return T
     */
    public function get(string $path, array $query, Closure $map): mixed
    {
        return $this->send('GET', $path, static fn (PendingRequest $request): Response => $request->get($path, $query), $map);
    }

    /**
     * @template T
     *
     * @param array<string, mixed> $body
     * @param Closure(array<string, mixed>): T $map
     * @return T
     */
    public function post(string $path, array $body, Closure $map): mixed
    {
        return $this->send('POST', $path, static fn (PendingRequest $request): Response => $request->post($path, $body), $map);
    }

    /**
     * @template T
     *
     * @param array<string, mixed> $body
     * @param Closure(array<string, mixed>): T $map
     * @return T
     */
    public function put(string $path, array $body, Closure $map): mixed
    {
        return $this->send('PUT', $path, static fn (PendingRequest $request): Response => $request->put($path, $body), $map);
    }

    public function delete(string $path): void
    {
        $this->send('DELETE', $path, static fn (PendingRequest $request): Response => $request->delete($path), null);
    }

    /**
     * Sends, settles the status, then maps the body. A failed status throws
     * the matching `RequestFailed`; a successful body the mapper cannot
     * read throws `UnexpectedResponse`. Both are logged with the body,
     * a success without it. With no mapper the body is left unread.
     *
     * @template T
     *
     * @param Closure(PendingRequest): Response $send
     * @param null|(Closure(array<string, mixed>): T) $map
     * @return ($map is null ? null : T)
     */
    private function send(string $method, string $path, Closure $send, ?Closure $map): mixed
    {
        $started = hrtime(true);
        $response = $send($this->request());
        $elapsed = (hrtime(true) - $started) / 1_000_000;

        if ($response->failed()) {
            $this->log($method, $path, $response, $elapsed, withBody: true);

            throw RequestFailed::fromResponse($response);
        }

        try {
            $result = $map instanceof Closure ? $map($this->body($response)) : null;
        } catch (Throwable $throwable) {
            $this->log($method, $path, $response, $elapsed, withBody: true);

            throw UnexpectedResponse::unmappable($response, $throwable);
        }

        $this->log($method, $path, $response, $elapsed, withBody: false);

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function body(Response $response): array
    {
        $body = $response->json();

        if (! is_array($body)) {
            throw new UnexpectedValueException('The body is not a JSON object.');
        }

        /** @var array<string, mixed> $body */
        return $body;
    }

    private function log(string $method, string $path, Response $response, float $elapsed, bool $withBody): void
    {
        if (! $this->logger instanceof LoggerInterface) {
            return;
        }

        $context = [
            'method' => $method,
            'path' => $path,
            'status' => $response->status(),
            'duration_ms' => (int) round($elapsed),
        ];

        if ($withBody) {
            $context['body'] = $response->body();
        }

        $this->logger->debug(sprintf('Asaas %s %s %d', $method, $path, $response->status()), $context);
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
}
