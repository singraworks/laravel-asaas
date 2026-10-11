<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use SingraWorks\LaravelAsaas\Enums\WebhookStatus;
use SingraWorks\LaravelAsaas\Events\WebhookReceived;
use SingraWorks\LaravelAsaas\Models\ReceivedWebhook;
use Throwable;

/**
 * Hands one stored webhook to the listeners of `WebhookReceived` and
 * records the outcome on its row. A row that is already processed, or that
 * another worker holds, is left alone, so queueing it twice is harmless.
 */
final class ProcessWebhook implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public readonly int $receivedWebhookId) {}

    /**
     * @throws Throwable what a listener threw, after recording it, so the queue sees the failure too
     */
    public function handle(Dispatcher $events): void
    {
        $claimed = ReceivedWebhook::query()
            ->whereKey($this->receivedWebhookId)
            ->whereIn('status', [WebhookStatus::Pending, WebhookStatus::Failed])
            ->increment('attempts', 1, ['status' => WebhookStatus::Processing]);

        $received = $claimed === 0 ? null : ReceivedWebhook::query()->find($this->receivedWebhookId);

        if ($received === null) {
            return;
        }

        try {
            $events->dispatch(new WebhookReceived($received->toEvent()));
        } catch (Throwable $throwable) {
            $received->markFailed($throwable);

            throw $throwable;
        }

        $received->markProcessed();
    }

    /**
     * Called by the queue when it gives up, a timeout included, which
     * `handle()` never gets to record.
     */
    public function failed(Throwable $throwable): void
    {
        ReceivedWebhook::query()->find($this->receivedWebhookId)?->markFailed($throwable);
    }
}
