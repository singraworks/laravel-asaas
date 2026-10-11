<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Console;

use Illuminate\Console\Command;
use SingraWorks\LaravelAsaas\Webhooks\Inbox;
use SingraWorks\LaravelAsaas\Webhooks\ProcessingStatus;
use SingraWorks\LaravelAsaas\Webhooks\ReceivedWebhook;

/**
 * Queues stored webhooks for the listeners again: every failed one, or the
 * rows named by id. A named row is retried whatever its state short of
 * processed, so one left processing by a worker that died can be freed.
 */
final class RetryWebhooks extends Command
{
    protected $signature = 'asaas:webhook:retry
        {id?* : Ids in asaas_received_webhooks to retry; every failed one by default}';

    protected $description = 'Queue received Asaas webhooks for their listeners again';

    public function handle(Inbox $inbox): int
    {
        /** @var list<string> $ids */
        $ids = $this->argument('id');

        $query = ReceivedWebhook::query()->where('status', '!=', ProcessingStatus::Processed);
        $query = $ids === [] ? $query->where('status', ProcessingStatus::Failed) : $query->whereKey($ids);

        $retried = 0;

        foreach ($query->lazyById() as $received) {
            $received->forceFill(['status' => ProcessingStatus::Pending])->save();
            $inbox->process($received);
            $retried++;
        }

        $skipped = $ids === [] ? 0 : count($ids) - $retried;

        $this->components->info(sprintf('%d webhook%s queued again.', $retried, $retried === 1 ? '' : 's'));

        if ($skipped > 0) {
            $this->components->warn(sprintf('%d id%s skipped: already processed, or not found.', $skipped, $skipped === 1 ? '' : 's'));
        }

        return self::SUCCESS;
    }
}
