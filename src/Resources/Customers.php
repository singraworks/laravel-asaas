<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use Illuminate\Support\LazyCollection;
use SingraWorks\LaravelAsaas\Connection;
use SingraWorks\LaravelAsaas\Data\CreateCustomer;
use SingraWorks\LaravelAsaas\Data\Customer;
use SingraWorks\LaravelAsaas\Data\CustomerFilters;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\UpdateCustomer;
use Spatie\LaravelData\Data;

/**
 * The `/customers` endpoints.
 */
final readonly class Customers
{
    /**
     * The largest page Asaas serves; `cursor` walks the list in pages this size.
     */
    public const int MAX_LIMIT = 100;

    public function __construct(private Connection $connection) {}

    public function create(CreateCustomer $customer): Customer
    {
        return Customer::from($this->connection->post('customers', $this->payload($customer))->json());
    }

    public function find(string $id): Customer
    {
        return Customer::from($this->connection->get('customers/'.$id)->json());
    }

    public function update(string $id, UpdateCustomer $changes): Customer
    {
        return Customer::from($this->connection->put('customers/'.$id, $this->payload($changes))->json());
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
        return Customer::from($this->connection->post('customers/'.$id.'/restore')->json());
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

        /** @var array{data: list<array<string, mixed>>, totalCount: int, hasMore: bool, limit: int, offset: int} $body */
        $body = $this->connection->get('customers', $query)->json();

        return new Page(
            array_map(Customer::from(...), $body['data']),
            $body['totalCount'],
            $body['hasMore'],
            $body['limit'],
            $body['offset'],
        );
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

    /**
     * The fields a request object has set, keyed as Asaas expects them.
     * `Optional` fields are already gone; only named keys can remain.
     *
     * @return array<string, mixed>
     */
    private function payload(Data $data): array
    {
        $payload = [];

        foreach ($data->toArray() as $field => $value) {
            if (is_string($field)) {
                $payload[$field] = $value;
            }
        }

        return $payload;
    }
}
