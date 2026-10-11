<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SingraWorks\LaravelAsaas\Exceptions\InvalidWebhook;

/**
 * The endpoint Asaas posts events to, at `asaas/webhook/{account?}`. Checks
 * the secret the account label calls for, stores the event in the `Inbox`,
 * queues it for the listeners of `WebhookReceived`, and answers 200 once it
 * is stored. A redelivery of a stored event is acknowledged and ignored.
 */
final readonly class WebhookController
{
    public function __construct(
        private WebhookTokens $tokens,
        private Inbox $inbox,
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

        $received = $this->inbox->store($webhook);

        if (! $received instanceof ReceivedWebhook) {
            return new JsonResponse(['received' => true, 'duplicate' => true]);
        }

        $this->inbox->process($received);

        return new JsonResponse(['received' => true]);
    }
}
