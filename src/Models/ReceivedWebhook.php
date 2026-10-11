<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use SingraWorks\LaravelAsaas\Enums\WebhookStatus;
use SingraWorks\LaravelAsaas\Webhooks\WebhookEvent;
use Throwable;

/**
 * An event the webhook endpoint accepted, stored before Asaas got its 200,
 * so that every delivery leaves a row whatever happens to it next: one per
 * Asaas event id, with how far its handling got.
 *
 * @property int $id
 * @property string $event_id Asaas's id for the event, see `WebhookEvent::$id`
 * @property string $event the event name as Asaas sent it
 * @property null|string $account the account label from the endpoint's URL
 * @property array<string, mixed> $payload the whole body as it arrived
 * @property WebhookStatus $status
 * @property int $attempts how many times a worker took it up
 * @property null|string $exception the last failure, class and message
 * @property null|Carbon $processed_at
 * @property Carbon $created_at when it arrived
 * @property Carbon $updated_at
 */
final class ReceivedWebhook extends Model
{
    use MassPrunable;

    protected $table = 'asaas_received_webhooks';

    protected $guarded = [];

    /**
     * Reads the stored body back into the event the listeners receive.
     */
    public function toEvent(): WebhookEvent
    {
        return WebhookEvent::fromPayload($this->payload, $this->account);
    }

    public function markProcessed(): void
    {
        $this->forceFill([
            'status' => WebhookStatus::Processed,
            'exception' => null,
            'processed_at' => $this->freshTimestamp(),
        ])->save();
    }

    public function markFailed(Throwable $throwable): void
    {
        $this->forceFill([
            'status' => WebhookStatus::Failed,
            'exception' => $throwable::class.': '.$throwable->getMessage(),
        ])->save();
    }

    /**
     * Processed rows older than `asaas.webhooks.prune_after_days`, for
     * `model:prune`. Pending and failed rows are kept until handled.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $days = config('asaas.webhooks.prune_after_days');

        $query = self::query()->where('status', WebhookStatus::Processed);

        return is_numeric($days) && (int) $days > 0
            ? $query->where('processed_at', '<', $this->freshTimestamp()->subDays((int) $days))
            : $query->whereRaw('1 = 0');
    }

    /**
     * Keeps `0.0` a float on the way into the column, so listeners read
     * the payload as it arrived.
     *
     * @param int $flags
     */
    protected function asJson(mixed $value, mixed $flags = 0): string
    {
        return parent::asJson($value, $flags | JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => WebhookStatus::class,
            'attempts' => 'integer',
            'processed_at' => 'datetime',
        ];
    }
}
