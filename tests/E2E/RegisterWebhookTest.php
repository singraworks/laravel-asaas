<?php

declare(strict_types=1);

use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Facades\Asaas;

it('registers the endpoint once, however many times the command runs', function (): void {
    $reference = self::reference();
    $url = 'https://example.com/asaas/webhook/'.$reference;

    config()->set('asaas.webhooks.token', 'whsec_e2e_'.bin2hex(random_bytes(16)));

    try {
        $this->artisan('asaas:webhook', ['--url' => $url, '--email' => 'e2e@example.com', '--name' => 'E2E '.$reference])
            ->expectsOutputToContain('Webhook created on Asaas sandbox.')
            ->assertSuccessful();

        $this->artisan('asaas:webhook', ['--url' => $url, '--email' => 'e2e@example.com', '--event' => ['PAYMENT_RECEIVED']])
            ->expectsOutputToContain('Webhook updated on Asaas sandbox.')
            ->assertSuccessful();

        $mine = array_values(array_filter(Asaas::webhooks()->list(limit: 100)->items, fn ($webhook): bool => $webhook->url === $url));

        expect($mine)->toHaveCount(1)
            ->and($mine[0]->events)->toBe([EventType::PaymentReceived])
            ->and($mine[0]->hasAuthToken)->toBeTrue()
            ->and($mine[0]->enabled)->toBeTrue();

        // A fresh webhook has nothing to report, and one that does not exist is caught.
        $this->artisan('asaas:webhook:check', ['--url' => $url])
            ->expectsOutputToContain('The webhook is enabled and delivering.')
            ->assertSuccessful();

        $this->artisan('asaas:webhook:check', ['--url' => $url.'/nobody'])
            ->expectsOutputToContain('No webhook on Asaas posts to this URL.')
            ->assertFailed();

        // The same key under a name: the command registers a labelled URL for it.
        config()->set('asaas.accounts.e2e', ['api_key' => getenv(self::API_KEY_VARIABLE)]);
        app()->forgetInstance(AsaasClient::class);

        $this->artisan('asaas:webhook', ['--account' => 'e2e', '--url' => $url.'/e2e', '--email' => 'e2e@example.com', '--name' => 'E2E '.$reference.' account'])
            ->expectsOutputToContain('Webhook created on Asaas sandbox for account "e2e".')
            ->assertSuccessful();

        expect(Asaas::webhooks()->forUrl($url.'/e2e'))->not->toBeNull();
    } finally {
        foreach (Asaas::webhooks()->list(limit: 100)->items as $webhook) {
            if (str_starts_with($webhook->url, $url)) {
                Asaas::webhooks()->delete($webhook->id);
            }
        }
    }
});
