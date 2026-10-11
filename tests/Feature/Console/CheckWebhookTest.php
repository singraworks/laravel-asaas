<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\Console\CheckWebhook;
use SingraWorks\LaravelAsaas\Data\Webhook;
use SingraWorks\LaravelAsaas\Events\WebhookUnhealthy;
use SingraWorks\LaravelAsaas\Tests\TestCase;
use SingraWorks\LaravelAsaas\Webhooks\WebhookIssue;

mutates(CheckWebhook::class, Webhook::class, WebhookIssue::class, WebhookUnhealthy::class);

/**
 * @param array<string, mixed> $changes
 */
function webhookOnAsaas(string $url = 'http://localhost/asaas/webhook', array $changes = []): array
{
    return [...TestCase::fixture('webhook'), 'url' => $url, ...$changes];
}

/**
 * @param list<array<string, mixed>> $webhooks
 */
function fakeWebhooksOnAsaas(array $webhooks, string $base = TestCase::SANDBOX): void
{
    Http::fake([
        $base.'/webhooks?*' => Http::response([
            'object' => 'list', 'hasMore' => false, 'totalCount' => count($webhooks), 'limit' => 100, 'offset' => 0, 'data' => $webhooks,
        ]),
    ]);
}

it('passes when the webhook for the route is enabled and delivering', function (): void {
    Event::fake();
    fakeWebhooksOnAsaas([webhookOnAsaas('https://elsewhere.example/hook', ['enabled' => false]), webhookOnAsaas()]);

    $this->artisan('asaas:webhook:check')
        ->expectsOutputToContain('http://localhost/asaas/webhook')
        ->expectsOutputToContain('sandbox')
        ->expectsOutputToContain('bbf67496-1379-4b6d-a348-fd5fa229f1c')
        ->expectsOutputToContain('The webhook is enabled and delivering.')
        ->assertSuccessful();

    Event::assertNotDispatched(WebhookUnhealthy::class);
});

it('fails and says so when no webhook posts to the route', function (): void {
    Event::fake();
    fakeWebhooksOnAsaas([webhookOnAsaas('https://elsewhere.example/hook')]);

    $this->artisan('asaas:webhook:check')
        ->expectsOutputToContain(WebhookIssue::NotRegistered->advice())
        ->assertFailed();

    Event::assertDispatched(WebhookUnhealthy::class, fn (WebhookUnhealthy $event): bool => $event->url === 'http://localhost/asaas/webhook'
        && $event->account === null
        && ! $event->webhook instanceof Webhook
        && $event->issues === [WebhookIssue::NotRegistered]);
});

it('names every issue the webhook has, worst first', function (): void {
    Event::fake();
    fakeWebhooksOnAsaas([webhookOnAsaas(changes: ['enabled' => false, 'interrupted' => true, 'hasAuthToken' => false, 'penalizedRequestsCount' => 4])]);

    $this->artisan('asaas:webhook:check')
        ->expectsOutputToContain('Penalized deliveries')
        ->expectsOutputToContain(WebhookIssue::NoAuthToken->advice())
        ->expectsOutputToContain(WebhookIssue::Disabled->advice())
        ->expectsOutputToContain(WebhookIssue::Interrupted->advice())
        ->expectsOutputToContain(WebhookIssue::Penalized->advice())
        ->assertFailed();

    Event::assertDispatched(WebhookUnhealthy::class, fn (WebhookUnhealthy $event): bool => $event->webhook?->id === 'bbf67496-1379-4b6d-a348-fd5fa229f1c'
        && $event->issues === [WebhookIssue::NoAuthToken, WebhookIssue::Disabled, WebhookIssue::Interrupted, WebhookIssue::Penalized]);
});

it('reads each flag on its own', function (array $changes, WebhookIssue $issue): void {
    expect(Webhook::from(webhookOnAsaas(changes: $changes))->issues())->toBe([$issue]);
})->with([
    'disabled' => [['enabled' => false], WebhookIssue::Disabled],
    'interrupted' => [['interrupted' => true], WebhookIssue::Interrupted],
    'one penalized delivery' => [['penalizedRequestsCount' => 1], WebhookIssue::Penalized],
    'no auth token' => [['hasAuthToken' => false], WebhookIssue::NoAuthToken],
]);

it('checks a named account at its labelled route, or a URL given', function (): void {
    Event::fake();
    fakeWebhooksOnAsaas([webhookOnAsaas('http://localhost/asaas/webhook/tenant-a', ['interrupted' => true])], TestCase::PRODUCTION);

    $this->artisan('asaas:webhook:check', ['--account' => 'tenant-a'])
        ->expectsOutputToContain('production')
        ->assertFailed();

    Event::assertDispatched(WebhookUnhealthy::class, fn (WebhookUnhealthy $event): bool => $event->account === 'tenant-a' && $event->issues === [WebhookIssue::Interrupted]);
    Http::assertSent(fn (Request $request): bool => $request->hasHeader('access_token', TestCase::PRODUCTION_KEY));

    fakeWebhooksOnAsaas([webhookOnAsaas('https://abc.example/hook')]);

    $this->artisan('asaas:webhook:check', ['--url' => 'https://abc.example/hook'])->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('access_token', TestCase::SANDBOX_KEY));
});

it('refuses an account it cannot resolve', function (): void {
    $this->artisan('asaas:webhook:check', ['--account' => 'nobody'])
        ->expectsOutputToContain('nobody')
        ->assertFailed();
});
