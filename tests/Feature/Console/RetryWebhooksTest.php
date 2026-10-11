<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use SingraWorks\LaravelAsaas\Console\RetryWebhooks;
use SingraWorks\LaravelAsaas\Events\WebhookReceived;
use SingraWorks\LaravelAsaas\Webhooks\ProcessingStatus;
use SingraWorks\LaravelAsaas\Webhooks\ReceivedWebhook;

mutates(RetryWebhooks::class);

function webhookIn(ProcessingStatus $status, string $id): ReceivedWebhook
{
    return ReceivedWebhook::query()->create([
        'event_id' => $id,
        'event' => 'PAYMENT_RECEIVED',
        'payload' => ['id' => $id, 'event' => 'PAYMENT_RECEIVED'],
        'status' => $status,
    ]);
}

it('retries every failed webhook by default, and nothing else', function (): void {
    Event::fake();
    webhookIn(ProcessingStatus::Failed, 'evt_1');
    webhookIn(ProcessingStatus::Failed, 'evt_2');
    $pending = webhookIn(ProcessingStatus::Pending, 'evt_3');
    webhookIn(ProcessingStatus::Processed, 'evt_4');

    $this->artisan('asaas:webhook:retry')
        ->expectsOutputToContain('2 webhooks queued again.')
        ->doesntExpectOutputToContain('skipped')
        ->assertSuccessful();

    Event::assertDispatchedTimes(WebhookReceived::class, 2);
    expect(ReceivedWebhook::query()->where('status', ProcessingStatus::Processed)->count())->toBe(3)
        ->and($pending->refresh()->status)->toBe(ProcessingStatus::Pending);
});

it('retries the webhooks named by id, a stuck one included, and says which it skipped', function (): void {
    Event::fake();
    $stuck = webhookIn(ProcessingStatus::Processing, 'evt_1');
    $done = webhookIn(ProcessingStatus::Processed, 'evt_2');
    webhookIn(ProcessingStatus::Failed, 'evt_3');

    $this->artisan('asaas:webhook:retry', ['id' => [$stuck->id, $done->id, 999]])
        ->expectsOutputToContain('1 webhook queued again.')
        ->expectsOutputToContain('2 ids skipped: already processed, or not found.')
        ->assertSuccessful();

    Event::assertDispatchedTimes(WebhookReceived::class, 1);
    expect($stuck->refresh()->status)->toBe(ProcessingStatus::Processed)
        ->and($stuck->attempts)->toBe(1);
});

it('says so when there is nothing to retry', function (): void {
    webhookIn(ProcessingStatus::Processed, 'evt_1');

    $this->artisan('asaas:webhook:retry', ['id' => [1]])
        ->expectsOutputToContain('0 webhooks queued again.')
        ->expectsOutputToContain('1 id skipped')
        ->assertSuccessful();
});
