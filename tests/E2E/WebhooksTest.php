<?php

declare(strict_types=1);

use SingraWorks\LaravelAsaas\Data\CreateWebhook;
use SingraWorks\LaravelAsaas\Data\UpdateWebhook;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Enums\SendType;
use SingraWorks\LaravelAsaas\Facades\Asaas;

it('creates a disabled webhook, reads it back, updates it and removes it', function (): void {
    $reference = self::reference();

    // Disabled, so the sandbox never posts to the placeholder URL.
    $created = Asaas::webhooks()->create(new CreateWebhook(
        name: 'E2E '.$reference,
        url: 'https://example.com/asaas/webhook/'.$reference,
        email: 'e2e@example.com',
        events: [EventType::PaymentReceived, EventType::PaymentOverdue],
        authToken: 'whsec_e2e_'.bin2hex(random_bytes(16)),
        sendType: SendType::NonSequentially,
        enabled: false,
    ));

    try {
        expect($created->id)->not->toBe('')
            ->and($created->name)->toBe('E2E '.$reference)
            ->and($created->enabled)->toBeFalse()
            ->and($created->hasAuthToken)->toBeTrue()
            ->and($created->sendType)->toBe(SendType::NonSequentially)
            ->and($created->events)->toEqualCanonicalizing([EventType::PaymentReceived, EventType::PaymentOverdue]);

        expect(Asaas::webhooks()->find($created->id)->url)->toBe('https://example.com/asaas/webhook/'.$reference);

        $updated = Asaas::webhooks()->update($created->id, new UpdateWebhook(name: 'E2E '.$reference.' (updated)', events: [EventType::PaymentConfirmed]));

        expect($updated->name)->toBe('E2E '.$reference.' (updated)')
            ->and($updated->events)->toBe([EventType::PaymentConfirmed]);

        $ids = array_map(static fn ($webhook): string => $webhook->id, Asaas::webhooks()->list()->items);

        expect($ids)->toContain($created->id);
    } finally {
        Asaas::webhooks()->delete($created->id);
    }
});
