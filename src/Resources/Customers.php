<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use Illuminate\Support\LazyCollection;
use SingraWorks\LaravelAsaas\Data\CreateCustomer;
use SingraWorks\LaravelAsaas\Data\Customer;
use SingraWorks\LaravelAsaas\Data\CustomerFilters;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\UpdateCustomer;

/**
 * The `/customers` endpoints.
 */
final readonly class Customers extends Resource
{
    public function create(CreateCustomer $customer): Customer
    {
        return $this->connection->post('customers', $this->payload($customer), Customer::from(...));
    }

    public function find(string $id): Customer
    {
        return $this->connection->get('customers/'.$id, [], Customer::from(...));
    }

    public function update(string $id, UpdateCustomer $changes): Customer
    {
        return $this->connection->put('customers/'.$id, $this->payload($changes), Customer::from(...));
    }

    /**
     * Also removes the customer's pending and overdue charges and their
     * subscriptions. `restore` brings the customer back.
     */
    public function delete(string $id): void
    {
        $this->connection->delete('customers/'.$id);
    }

    public function restore(string $id): Customer
    {
        return $this->connection->post('customers/'.$id.'/restore', [], Customer::from(...));
    }

    /**
     * One page. Without `limit`, Asaas picks its own page size.
     *
     * @return Page<Customer>
     */
    public function list(?CustomerFilters $filters = null, ?int $limit = null, int $offset = 0): Page
    {
        $query = $this->payload($filters ?? new CustomerFilters) + ['offset' => $offset];

        if ($limit !== null) {
            $query['limit'] = $limit;
        }

        return $this->connection->get('customers', $query, static fn (array $body): Page => Page::fromBody($body, Customer::from(...)));
    }

    /**
     * Every matching customer, fetching the next page only when the previous
     * one has been consumed.
     *
     * @return LazyCollection<int, Customer>
     */
    public function cursor(?CustomerFilters $filters = null): LazyCollection
    {
        return LazyCollection::make(function () use ($filters) {
            $offset = 0;

            do {
                $page = $this->list($filters, self::MAX_LIMIT, $offset);

                foreach ($page->items as $customer) {
                    yield $customer;
                }

                $offset += self::MAX_LIMIT;
            } while ($page->hasMore);
        });
    }
}
