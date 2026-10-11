<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use SingraWorks\LaravelAsaas\Data\CreateWebhook;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\UpdateWebhook;
use SingraWorks\LaravelAsaas\Data\Webhook;

/**
 * The `/webhooks` endpoints: the configurations Asaas posts events from.
 * Receiving the events is the endpoint's job, see `Webhooks\WebhookController`.
 */
final readonly class Webhooks extends Resource
{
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
