<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Psr\Log\LoggerInterface;
use SingraWorks\LaravelAsaas\Events\WebhookRejected;
use SingraWorks\LaravelAsaas\Exceptions\InvalidWebhook;

/**
 * The endpoint Asaas posts events to, at `asaas/webhook/{account?}`. Checks
 * the secret the account label calls for, stores the event in the `Inbox`,
 * queues it for the listeners of `WebhookReceived`, and answers 200 once it
 * is stored. A redelivery of a stored event is acknowledged and ignored. A
 * refused delivery dispatches `WebhookRejected`; every delivery leaves one
 * debug line on `asaas.log_channel` when one is set.
 */
final readonly class WebhookController
{
    public function __construct(
        private WebhookTokens $tokens,
        private Inbox $inbox,
        private Dispatcher $events,
        private ?LoggerInterface $logger = null,
    ) {}

    public function __invoke(Request $request, ?string $account = null): JsonResponse
    {
        $expected = $this->tokens->tokenFor($account);
        $given = (string) $request->header('asaas-access-token', '');

        if ($expected === null) {
            return $this->reject(Rejection::UnknownAccount, $request, $account, 'The asaas-access-token header does not match.');
        }

        if ($given === '') {
            return $this->reject(Rejection::MissingToken, $request, $account, 'The asaas-access-token header does not match.');
        }

        if (! hash_equals($expected, $given)) {
            return $this->reject(Rejection::WrongToken, $request, $account, 'The asaas-access-token header does not match.');
        }

        try {
            /** @var array<string, mixed> $payload */
            $payload = $request->json()->all();
            $webhook = WebhookEvent::fromPayload($payload, $account);
        } catch (InvalidWebhook $invalidWebhook) {
            return $this->reject(Rejection::Malformed, $request, $account, $invalidWebhook->getMessage());
        }

        $received = $this->inbox->store($webhook);

        $this->logger?->debug(sprintf('Asaas webhook %s %s', $webhook->event, $received instanceof ReceivedWebhook ? 'stored' : 'duplicate'), [
            'event_id' => $webhook->id,
            'event' => $webhook->event,
            'account' => $account,
            'duplicate' => ! $received instanceof ReceivedWebhook,
        ]);

        if (! $received instanceof ReceivedWebhook) {
            return new JsonResponse(['received' => true, 'duplicate' => true]);
        }

        $this->inbox->process($received);

        return new JsonResponse(['received' => true]);
    }

    /**
     * The answer tells the caller no more than before; which check failed
     * goes to the event and the log only.
     */
    private function reject(Rejection $reason, Request $request, ?string $account, string $error): JsonResponse
    {
        $this->logger?->debug('Asaas webhook rejected: '.$reason->value, [
            'reason' => $reason->value,
            'account' => $account,
            'ip' => $request->ip(),
        ]);

        $this->events->dispatch(new WebhookRejected($reason, $account, $request->ip()));

        return new JsonResponse(['error' => $error], $reason->status());
    }
}
