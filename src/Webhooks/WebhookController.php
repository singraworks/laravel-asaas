<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SingraWorks\LaravelAsaas\Events\WebhookReceived;
use SingraWorks\LaravelAsaas\Exceptions\InvalidWebhook;

/**
 * The endpoint Asaas posts events to, at `asaas/webhook/{account?}`. Checks
 * the secret the account label calls for, drops a redelivery it has seen,
 * dispatches `WebhookReceived`, and answers 200 at once; the work belongs
 * to listeners.
 */
final readonly class WebhookController
{
    public function __construct(
        private Config $config,
        private Cache $cache,
        private Dispatcher $events,
        private WebhookTokens $tokens,
    ) {}

    public function __invoke(Request $request, ?string $account = null): JsonResponse
    {
        $expected = $this->tokens->tokenFor($account);

        if ($expected === null || ! hash_equals($expected, (string) $request->header('asaas-access-token', ''))) {
            return new JsonResponse(['error' => 'The asaas-access-token header does not match.'], 401);
        }

        try {
            /** @var array<string, mixed> $payload */
            $payload = $request->json()->all();
            $webhook = WebhookEvent::fromPayload($payload, $account);
        } catch (InvalidWebhook $invalidWebhook) {
            return new JsonResponse(['error' => $invalidWebhook->getMessage()], 400);
        }

        if ($this->seenBefore($webhook)) {
            return new JsonResponse(['received' => true, 'duplicate' => true]);
        }

        $this->events->dispatch(new WebhookReceived($webhook));

        return new JsonResponse(['received' => true]);
    }

    /**
     * Remembers the event id for `dedupe_ttl` seconds; a second delivery in
     * that window is acknowledged and ignored. A ttl of 0 turns this off.
     */
    private function seenBefore(WebhookEvent $webhook): bool
    {
        $ttl = $this->config->get('asaas.webhooks.dedupe_ttl', 0);
        $ttl = is_numeric($ttl) ? (int) $ttl : 0;

        if ($ttl <= 0) {
            return false;
        }

        return ! $this->cache->add('asaas:webhook:'.$webhook->id, true, $ttl);
    }
}
