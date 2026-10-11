<?php

declare(strict_types=1);
use SingraWorks\BrFields\Documents\Cpf;
use SingraWorks\LaravelAsaas\Data\CreateCustomer;
use SingraWorks\LaravelAsaas\Data\CreatePayment;
use SingraWorks\LaravelAsaas\Data\Payment;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Tests\E2E\Support\Receiver;
use SingraWorks\LaravelAsaas\Tests\E2E\Support\Tunnel;
use SingraWorks\LaravelAsaas\Webhooks\WebhookEvent;
use SingraWorks\LaravelAsaas\Webhooks\WebhookRegistration;

/**
 * The whole loop, for real: the package exposed through a tunnel, registered
 * on the sandbox, and the events Asaas posts back when a payment is created
 * and deleted. Needs cloudflared or ngrok on the machine; skips otherwise.
 */
it('receives the events Asaas posts for a payment through a live tunnel', function (): void {
    $tunnel = Tunnel::available();

    if (! $tunnel instanceof Tunnel) {
        $this->markTestSkipped('Install cloudflared or ngrok to run the webhook delivery test.');
    }

    $reference = self::reference();
    $receiver = new Receiver(apiKey: (string) getenv(self::API_KEY_VARIABLE), webhookToken: 'whsec_e2e_'.bin2hex(random_bytes(16)));
    $webhookId = null;

    try {
        $receiver->start();
        $url = $tunnel->open($receiver->port).'/asaas/webhook';

        // Through the tunnel, the endpoint must refuse a delivery without the token.
        waitFor(fn (): bool => Tunnel::probe($url) === 401, seconds: 60, what: 'the tunnel to reach the receiver');

        $webhookId = Asaas::webhooks()->register(new WebhookRegistration(
            url: $url,
            email: 'e2e@example.com',
            authToken: $receiver->webhookToken,
            name: 'E2E '.$reference,
            events: [EventType::PaymentCreated, EventType::PaymentDeleted],
        ))->webhook->id;

        $customer = Asaas::customers()->create(new CreateCustomer(name: 'E2E '.$reference, cpfCnpj: Cpf::generate(), notificationDisabled: true));
        $this->customers[] = $customer->id;

        $payment = Asaas::payments()->create(new CreatePayment(
            customer: $customer->id,
            billingType: BillingType::Pix,
            value: 5,
            dueDate: new DateTimeImmutable('+7 days'),
            description: 'E2E '.$reference,
            externalReference: $reference,
        ));
        Asaas::payments()->delete($payment->id);

        $about = fn (string $event): array => array_values(array_filter(
            $receiver->events(),
            fn (array $received): bool => $received['event'] === $event && ($received['payload']['payment']['id'] ?? null) === $payment->id,
        ));

        waitFor(fn (): bool => $about('PAYMENT_CREATED') !== [] && $about('PAYMENT_DELETED') !== [], seconds: 90, what: 'PAYMENT_CREATED and PAYMENT_DELETED to arrive');

        $created = $about('PAYMENT_CREATED')[0];
        $deleted = $about('PAYMENT_DELETED')[0];

        expect($created['id'])->toStartWith('evt_')
            ->and($created['account'])->toBeNull()
            ->and($created['payload']['payment']['externalReference'])->toBe($reference);

        // Only webhooks carry these, null until the customer opens the invoice or boleto.
        // confirmedDate is left out: Asaas sends it only once a payment is confirmed.
        expect($created['payload']['payment'])->toHaveKeys(['lastInvoiceViewedDate', 'lastBankSlipViewedDate']);

        // Each one went through the inbox: stored once, its listener run once.
        expect($receiver->stored())->toMatchArray([
            $created['id'] => ['event' => 'PAYMENT_CREATED', 'status' => 'processed', 'attempts' => 1],
            $deleted['id'] => ['event' => 'PAYMENT_DELETED', 'status' => 'processed', 'attempts' => 1],
        ]);

        $mapped = WebhookEvent::fromPayload($deleted['payload'])->payment();

        expect($mapped)->toBeInstanceOf(Payment::class)
            ->and($mapped->id)->toBe($payment->id)
            ->and($mapped->deleted)->toBeTrue();
    } finally {
        if ($webhookId !== null) {
            Asaas::webhooks()->delete($webhookId);
        }

        // ASAAS_E2E_DUMP=path keeps the raw deliveries, one JSON line each, for a look at what Asaas really sends.
        $dump = getenv('ASAAS_E2E_DUMP');

        if (is_string($dump) && $dump !== '' && is_file($receiver->eventsFile)) {
            copy($receiver->eventsFile, $dump);
        }

        $tunnel->close();
        $receiver->stop();
    }
});

/**
 * Polls until the condition holds, or fails naming what did not happen.
 */
function waitFor(Closure $condition, int $seconds, string $what): void
{
    $deadline = microtime(true) + $seconds;

    do {
        try {
            if ($condition() === true) {
                return;
            }
        } catch (Throwable) {
            // not yet
        }

        usleep(500_000);
    } while (microtime(true) < $deadline);

    test()->fail(sprintf('Waited %d seconds for %s.', $seconds, $what));
}
