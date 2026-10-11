<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use Illuminate\Support\LazyCollection;
use SingraWorks\LaravelAsaas\Data\CreatePayment;
use SingraWorks\LaravelAsaas\Data\IdentificationField;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\Payment;
use SingraWorks\LaravelAsaas\Data\PaymentFilters;
use SingraWorks\LaravelAsaas\Data\PixQrCode;
use SingraWorks\LaravelAsaas\Data\ReceiveInCash;
use SingraWorks\LaravelAsaas\Data\RefundPayment;
use SingraWorks\LaravelAsaas\Data\UpdatePayment;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use UnexpectedValueException;

/**
 * The `/payments` endpoints for the life of a boleto or Pix payment. Card
 * data, documents, chargebacks and the `/lean` variants are not here.
 */
final readonly class Payments extends Resource
{
    public function create(CreatePayment $payment): Payment
    {
        return $this->connection->post('payments', $this->payload($payment), Payment::from(...));
    }

    public function find(string $id): Payment
    {
        return $this->connection->get('payments/'.$id, [], Payment::from(...));
    }

    public function update(string $id, UpdatePayment $changes): Payment
    {
        return $this->connection->put('payments/'.$id, $this->payload($changes), Payment::from(...));
    }

    /**
     * Only a payment not yet received can be deleted. `restore` brings it back.
     */
    public function delete(string $id): void
    {
        $this->connection->delete('payments/'.$id);
    }

    public function restore(string $id): Payment
    {
        return $this->connection->post('payments/'.$id.'/restore', [], Payment::from(...));
    }

    /**
     * The status alone, cheaper than `find` when that is all that matters.
     */
    public function status(string $id): PaymentStatus
    {
        return $this->connection->get('payments/'.$id.'/status', [], static function (array $body): PaymentStatus {
            $status = $body['status'] ?? null;

            if (! is_string($status)) {
                throw new UnexpectedValueException('The body carries no status.');
            }

            return PaymentStatus::from($status);
        });
    }

    /**
     * Without `$refund`, the whole payment is refunded.
     */
    public function refund(string $id, ?RefundPayment $refund = null): Payment
    {
        return $this->connection->post('payments/'.$id.'/refund', $refund instanceof RefundPayment ? $this->payload($refund) : [], Payment::from(...));
    }

    /**
     * For a Pix payment, or an undefined one, which Asaas also lets the
     * customer pay by Pix.
     */
    public function pixQrCode(string $id): PixQrCode
    {
        return $this->connection->get('payments/'.$id.'/pixQrCode', [], PixQrCode::from(...));
    }

    /**
     * For a boleto payment.
     */
    public function identificationField(string $id): IdentificationField
    {
        return $this->connection->get('payments/'.$id.'/identificationField', [], IdentificationField::from(...));
    }

    /**
     * Marks a payment as settled outside Asaas, in cash or by any other means
     * Asaas did not see.
     */
    public function receiveInCash(string $id, ReceiveInCash $receipt): Payment
    {
        return $this->connection->post('payments/'.$id.'/receiveInCash', $this->payload($receipt), Payment::from(...));
    }

    public function undoReceiveInCash(string $id): Payment
    {
        return $this->connection->post('payments/'.$id.'/undoReceivedInCash', [], Payment::from(...));
    }

    /**
     * One page. Without `limit`, Asaas picks its own page size.
     *
     * @return Page<Payment>
     */
    public function list(?PaymentFilters $filters = null, ?int $limit = null, int $offset = 0): Page
    {
        $query = $this->payload($filters ?? new PaymentFilters) + ['offset' => $offset];

        if ($limit !== null) {
            $query['limit'] = $limit;
        }

        return $this->connection->get('payments', $query, static fn (array $body): Page => Page::fromBody($body, Payment::from(...)));
    }

    /**
     * Every matching payment, fetching the next page only when the previous
     * one has been consumed.
     *
     * @return LazyCollection<int, Payment>
     */
    public function cursor(?PaymentFilters $filters = null): LazyCollection
    {
        return LazyCollection::make(function () use ($filters) {
            $offset = 0;

            do {
                $page = $this->list($filters, self::MAX_LIMIT, $offset);

                foreach ($page->items as $payment) {
                    yield $payment;
                }

                $offset += self::MAX_LIMIT;
            } while ($page->hasMore);
        });
    }
}
