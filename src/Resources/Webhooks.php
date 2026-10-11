<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use SingraWorks\LaravelAsaas\Data\CreateWebhook;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\UpdateWebhook;
use SingraWorks\LaravelAsaas\Data\Webhook;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Webhooks\Registration;
use SingraWorks\LaravelAsaas\Webhooks\WebhookRegistration;

/**
 * The `/webhooks` endpoints: the configurations Asaas posts events from.
 * Receiving the events is the endpoint's job, see `Http\Controllers\WebhookController`.
 */
final readonly class Webhooks extends Resource
{
    /**
     * Makes Asaas post to a URL with a secret: updates the webhook already
     * registered for that URL, enabling it and clearing an interruption, or
     * creates one. Running it again never makes a second webhook.
     */
    public function register(WebhookRegistration $registration): Registration
    {
        $events = $registration->events ?? EventType::defaults();
        $existing = $this->forUrl($registration->url);

        if ($existing instanceof Webhook) {
            return new Registration($this->update($existing->id, new UpdateWebhook(
                name: $registration->name,
                email: $registration->email,
                events: $events,
                authToken: $registration->authToken,
                sendType: $registration->sendType,
                enabled: true,
                interrupted: false,
            )), created: false);
        }

        return new Registration($this->create(new CreateWebhook(
            name: $registration->name,
            url: $registration->url,
            email: $registration->email,
            events: $events,
            authToken: $registration->authToken,
            sendType: $registration->sendType,
        )), created: true);
    }

    /**
     * The webhook Asaas posts to this URL, if any. Asaas allows ten per
     * account, so one page is every webhook there is.
     */
    public function forUrl(string $url): ?Webhook
    {
        foreach ($this->list(limit: self::MAX_LIMIT)->items as $webhook) {
            if ($webhook->url === $url) {
                return $webhook;
            }
        }

        return null;
    }

    public function create(CreateWebhook $webhook): Webhook
    {
        return $this->connection->post('webhooks', $this->payload($webhook), Webhook::from(...));
    }

    public function find(string $id): Webhook
    {
        return $this->connection->get('webhooks/'.$id, [], Webhook::from(...));
    }

    public function update(string $id, UpdateWebhook $changes): Webhook
    {
        return $this->connection->put('webhooks/'.$id, $this->payload($changes), Webhook::from(...));
    }

    public function delete(string $id): void
    {
        $this->connection->delete('webhooks/'.$id);
    }

    /**
     * Lifts the penalty Asaas applies to a webhook after failed deliveries.
     */
    public function removeBackoff(string $id): Webhook
    {
        return $this->connection->post('webhooks/'.$id.'/removeBackoff', [], Webhook::from(...));
    }

    /**
     * @return Page<Webhook>
     */
    public function list(?int $limit = null, int $offset = 0): Page
    {
        $query = ['offset' => $offset];

        if ($limit !== null) {
            $query['limit'] = $limit;
        }

        return $this->connection->get('webhooks', $query, static fn (array $body): Page => Page::fromBody($body, Webhook::from(...)));
    }
}
