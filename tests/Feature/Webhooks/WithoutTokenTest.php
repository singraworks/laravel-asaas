<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests\Feature\Webhooks;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use SingraWorks\LaravelAsaas\Tests\WithoutWebhookTokenTestCase;

/**
 * A class test, since the directory is bound to the ordinary TestCase and
 * this one needs the application booted without a webhook token.
 */
final class WithoutTokenTest extends WithoutWebhookTokenTestCase
{
    #[Test]
    public function it_has_no_webhook_endpoint_without_a_token_to_check_deliveries_against(): void
    {
        $this->assertFalse(Route::has('asaas.webhook'));

        $this->postJson('/asaas/webhook', ['id' => 'evt_1', 'event' => 'PAYMENT_RECEIVED'])->assertNotFound();
    }
}
