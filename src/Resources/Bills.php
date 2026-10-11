<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use Illuminate\Support\LazyCollection;
use SingraWorks\LaravelAsaas\Data\Bill;
use SingraWorks\LaravelAsaas\Data\BillSimulation;
use SingraWorks\LaravelAsaas\Data\CreateBill;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Enums\BillStatus;

/**
 * The `/bill` endpoints: paying boletos out of the account's balance
 * (Asaas's "Pague Contas"). Accepting the request is not paying; the bill
 * moves through `BillStatus` afterwards, best followed through the BILL_*
 * webhook events.
 */
final readonly class Bills extends Resource
{
    /**
     * Asks Asaas to pay a boleto. Check `finance()->balance()` first: the
     * amount, plus the fee `simulate()` quotes, leaves the account.
     */
    public function create(CreateBill $bill): Bill
    {
        return $this->connection->post('bill', $this->payload($bill), Bill::from(...));
    }

    /**
     * The same as `create()`, under the name the action goes by.
     */
    public function pay(CreateBill $bill): Bill
    {
        return $this->create($bill);
    }

    /**
     * Reads a digitable line, or a bar code, without paying: the fee, the
     * earliest schedule date, and what the boleto says about itself.
     */
    public function simulate(?string $identificationField = null, ?string $barCode = null): BillSimulation
    {
        $body = array_filter(['identificationField' => $identificationField, 'barCode' => $barCode], is_string(...));

        return $this->connection->post('bill/simulate', $body, BillSimulation::from(...));
    }

    public function find(string $id): Bill
    {
        return $this->connection->get('bill/'.$id, [], Bill::from(...));
    }

    /**
     * Stops a payment not yet executed; `Bill::$canBeCancelled` says whether
     * it still can be.
     */
    public function cancel(string $id): Bill
    {
        return $this->connection->post('bill/'.$id.'/cancel', [], Bill::from(...));
    }

    /**
     * One page, of every bill or those in one status. Without `limit`,
     * Asaas picks its own page size.
     *
     * @return Page<Bill>
     */
    public function list(?BillStatus $status = null, ?int $limit = null, int $offset = 0): Page
    {
        $query = ['offset' => $offset];

        if ($status instanceof BillStatus) {
            $query['status'] = $status->value;
        }

        if ($limit !== null) {
            $query['limit'] = $limit;
        }

        return $this->connection->get('bill', $query, static fn (array $body): Page => Page::fromBody($body, Bill::from(...)));
    }

    /**
     * Every matching bill, fetching the next page only when the previous
     * one has been consumed.
     *
     * @return LazyCollection<int, Bill>
     */
    public function cursor(?BillStatus $status = null): LazyCollection
    {
        return LazyCollection::make(function () use ($status) {
            $offset = 0;

            do {
                $page = $this->list($status, self::MAX_LIMIT, $offset);

                foreach ($page->items as $bill) {
                    yield $bill;
                }

                $offset += self::MAX_LIMIT;
            } while ($page->hasMore);
        });
    }
}
