<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Debug\ExceptionHandler;
use SingraWorks\LaravelAsaas\Enums\WebhookStatus;
use SingraWorks\LaravelAsaas\Jobs\ProcessWebhook;
use SingraWorks\LaravelAsaas\Models\ReceivedWebhook;
use Throwable;

/**
 * Where accepted webhooks go: a row in `asaas_received_webhooks` first, then
 * a `ProcessWebhook` job on the queue `asaas.webhooks.queue` names. Once the
 * row exists the event is Asaas's no longer; whatever fails after that is
 * recorded on the row and reported, never answered back to Asaas.
 */
final readonly class Inbox
{
    public function __construct(
        private Config $config,
        private Dispatcher $bus,
        private ExceptionHandler $exceptions,
    ) {}

    /**
     * Stores the event, or returns null when its id is stored already.
     */
    public function store(WebhookEvent $webhook): ?ReceivedWebhook
    {
        $received = ReceivedWebhook::query()->createOrFirst(['event_id' => $webhook->id], [
            'event' => $webhook->event,
            'account' => $webhook->account,
            'payload' => $webhook->payload,
            'status' => WebhookStatus::Pending,
        ]);

        return $received->wasRecentlyCreated ? $received : null;
    }

    /**
     * Queues the stored event for the listeners. A queue that cannot take
     * the job, or a listener failing under the sync driver, marks the row
     * failed and is reported instead of thrown.
     */
    public function process(ReceivedWebhook $received): void
    {
        /** @var array{connection?: null|string, queue?: null|string} $queue */
        $queue = $this->config->get('asaas.webhooks.queue', []);

        try {
            $this->bus->dispatch(
                new ProcessWebhook($received->id)
                    ->onConnection($queue['connection'] ?? null)
                    ->onQueue($queue['queue'] ?? null),
            );
        } catch (Throwable $throwable) {
            $received->markFailed($throwable);
            $this->exceptions->report($throwable);
        }
    }
}
