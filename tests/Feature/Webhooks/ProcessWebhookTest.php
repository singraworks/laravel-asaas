<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use SingraWorks\LaravelAsaas\Enums\WebhookStatus;
use SingraWorks\LaravelAsaas\Events\WebhookReceived;
use SingraWorks\LaravelAsaas\Jobs\ProcessWebhook;
use SingraWorks\LaravelAsaas\Models\ReceivedWebhook;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(ProcessWebhook::class, ReceivedWebhook::class);

function storedWebhook(WebhookStatus $status = WebhookStatus::Pending, ?string $account = 'tenant-a'): ReceivedWebhook
{
    $payload = TestCase::fixture('webhook-event');

    return ReceivedWebhook::query()->create([
        'event_id' => $payload['id'],
        'event' => $payload['event'],
        'account' => $account,
        'payload' => $payload,
        'status' => $status,
    ]);
}

it('hands the stored event to the listeners, as it arrived, and marks it processed', function (): void {
    Event::fake();
    $received = storedWebhook();

    dispatch_sync(new ProcessWebhook($received->id));

    Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $event): bool => $event->webhook->id === 'evt_05b708f961d739ea7eba7e4db318f621&368604920'
        && $event->webhook->account === 'tenant-a'
        && $event->webhook->payment()->id === 'pay_080225913252');

    $received->refresh();

    expect($received->status)->toBe(WebhookStatus::Processed)
        ->and($received->attempts)->toBe(1)
        ->and($received->processed_at)->toBeInstanceOf(Carbon::class);
});

it('holds the event as processing while the listeners run', function (): void {
    $received = storedWebhook();
    $seen = null;
    Event::listen(WebhookReceived::class, static function () use ($received, &$seen): void {
        $seen = $received->refresh()->status;
    });

    dispatch_sync(new ProcessWebhook($received->id));

    expect($seen)->toBe(WebhookStatus::Processing);
});

it('keeps the payload as it arrived, whole floats included', function (): void {
    $received = ReceivedWebhook::query()->create(['event_id' => 'evt_1', 'event' => 'PAYMENT_RECEIVED', 'payload' => ['value' => 5.0, 'fine' => ['value' => 0.0]], 'status' => WebhookStatus::Pending]);

    expect(ReceivedWebhook::query()->findOrFail($received->id)->payload)->toBe(['value' => 5.0, 'fine' => ['value' => 0.0]]);
});

it('takes a failed event up again, and clears the old failure once it passes', function (): void {
    Event::fake();
    $received = storedWebhook(WebhookStatus::Failed);
    $received->forceFill(['attempts' => 2, 'exception' => 'RuntimeException: earlier'])->save();

    dispatch_sync(new ProcessWebhook($received->id));

    $received->refresh();

    expect($received->status)->toBe(WebhookStatus::Processed)
        ->and($received->attempts)->toBe(3)
        ->and($received->exception)->toBeNull();
});

it('leaves alone an event that is processed, held by another worker, or gone', function (WebhookStatus $status): void {
    Event::fake();
    $received = storedWebhook($status);

    dispatch_sync(new ProcessWebhook($received->id));
    dispatch_sync(new ProcessWebhook($received->id + 1));

    Event::assertNotDispatched(WebhookReceived::class);
    expect($received->refresh()->attempts)->toBe(0)
        ->and($received->status)->toBe($status);
})->with([WebhookStatus::Processed, WebhookStatus::Processing]);

it('records what a listener threw, and throws it on for the queue', function (): void {
    Event::listen(WebhookReceived::class, static function (): never {
        throw new RuntimeException('The order table is locked.');
    });
    $received = storedWebhook();

    expect(fn () => new ProcessWebhook($received->id)->handle(app('events')))->toThrow(RuntimeException::class, 'The order table is locked.');

    $received->refresh();

    expect($received->status)->toBe(WebhookStatus::Failed)
        ->and($received->attempts)->toBe(1)
        ->and($received->exception)->toBe('RuntimeException: The order table is locked.');
});

it('marks the event failed when the queue gives up on the job', function (): void {
    $received = storedWebhook(WebhookStatus::Processing);

    new ProcessWebhook($received->id)->failed(new RuntimeException('Timed out.'));
    new ProcessWebhook($received->id + 1)->failed(new RuntimeException('Gone.'));

    expect($received->refresh()->status)->toBe(WebhookStatus::Failed)
        ->and($received->exception)->toBe('RuntimeException: Timed out.');
});

it('prunes processed events past the configured age, and keeps the ones still owed handling', function (): void {
    Carbon::setTestNow('2026-10-11 12:00:00');

    $old = fn (string $id, WebhookStatus $status, ?string $processedAt): ReceivedWebhook => tap(
        ReceivedWebhook::query()->create(['event_id' => $id, 'event' => 'PAYMENT_RECEIVED', 'payload' => [], 'status' => $status]),
        fn (ReceivedWebhook $received): bool => $received->forceFill(['processed_at' => $processedAt])->save(),
    );

    $old('evt_old', WebhookStatus::Processed, '2026-09-01 12:00:00');
    $old('evt_recent', WebhookStatus::Processed, '2026-10-01 12:00:00');
    $old('evt_failed', WebhookStatus::Failed, null);
    $old('evt_pending', WebhookStatus::Pending, null);

    new ReceivedWebhook()->pruneAll();

    expect(ReceivedWebhook::query()->orderBy('id')->pluck('event_id')->all())->toBe(['evt_recent', 'evt_failed', 'evt_pending']);

    config()->set('asaas.webhooks.prune_after_days');
    new ReceivedWebhook()->pruneAll();

    expect(ReceivedWebhook::query()->count())->toBe(3);

    config()->set('asaas.webhooks.prune_after_days', 0);
    new ReceivedWebhook()->pruneAll();

    expect(ReceivedWebhook::query()->count())->toBe(3);

    config()->set('asaas.webhooks.prune_after_days', '1');
    new ReceivedWebhook()->pruneAll();

    expect(ReceivedWebhook::query()->pluck('event_id')->sort()->values()->all())->toBe(['evt_failed', 'evt_pending']);
});
