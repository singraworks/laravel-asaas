<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use Illuminate\Support\LazyCollection;
use SingraWorks\LaravelAsaas\Data\CreateSubscription;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\Payment;
use SingraWorks\LaravelAsaas\Data\Subscription;
use SingraWorks\LaravelAsaas\Data\SubscriptionFilters;
use SingraWorks\LaravelAsaas\Data\UpdateSubscription;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;

/**
 * The `/subscriptions` endpoints for recurring payments without a card on
 * file. Card subscriptions, payment books and invoice settings are not here.
 */
final readonly class Subscriptions extends Resource
{
    public function create(CreateSubscription $subscription): Subscription
    {
        return $this->connection->post('subscriptions', $this->payload($subscription), Subscription::from(...));
    }

    public function find(string $id): Subscription
    {
        return $this->connection->get('subscriptions/'.$id, [], Subscription::from(...));
    }

    public function update(string $id, UpdateSubscription $changes): Subscription
    {
        return $this->connection->put('subscriptions/'.$id, $this->payload($changes), Subscription::from(...));
    }

    /**
     * Ends it for good: no more payments, and Asaas removes the pending and
     * overdue ones it generated. To pause it and keep them, update `status`
     * to `Inactive` instead. `list()` still finds it with `includeDeleted`
     * or `deletedOnly`.
     */
    public function delete(string $id): void
    {
        $this->connection->delete('subscriptions/'.$id);
    }

    /**
     * One page of the payments the subscription has generated. The same
     * list comes from `payments()->list()` filtered by `subscription`.
     *
     * @return Page<Payment>
     */
    public function payments(string $id, ?PaymentStatus $status = null, ?int $limit = null, int $offset = 0): Page
    {
        $query = ['offset' => $offset];

        if ($status instanceof PaymentStatus) {
            $query['status'] = $status->value;
        }

        if ($limit !== null) {
            $query['limit'] = $limit;
        }

        return $this->connection->get('subscriptions/'.$id.'/payments', $query, static fn (array $body): Page => Page::fromBody($body, Payment::from(...)));
    }

    /**
     * One page. Without `limit`, Asaas picks its own page size.
     *
     * @return Page<Subscription>
     */
    public function list(?SubscriptionFilters $filters = null, ?int $limit = null, int $offset = 0): Page
    {
        $query = $this->query($filters ?? new SubscriptionFilters) + ['offset' => $offset];

        if ($limit !== null) {
            $query['limit'] = $limit;
        }

        return $this->connection->get('subscriptions', $query, static fn (array $body): Page => Page::fromBody($body, Subscription::from(...)));
    }

    /**
     * Every matching subscription, fetching the next page only when the
     * previous one has been consumed.
     *
     * @return LazyCollection<int, Subscription>
     */
    public function cursor(?SubscriptionFilters $filters = null): LazyCollection
    {
        return LazyCollection::make(function () use ($filters) {
            $offset = 0;

            do {
                $page = $this->list($filters, self::MAX_LIMIT, $offset);

                foreach ($page->items as $subscription) {
                    yield $subscription;
                }

                $offset += self::MAX_LIMIT;
            } while ($page->hasMore);
        });
    }
}
