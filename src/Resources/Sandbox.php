<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use SingraWorks\LaravelAsaas\Data\Payment;

/**
 * The `/sandbox` endpoints, which exist only there: they make things
 * happen that a customer or a bank would in production. `AsaasClient::
 * sandbox()` refuses to hand this out for a production key.
 */
final readonly class Sandbox extends Resource
{
    /**
     * Marks a payment as paid, as the customer would. The amount lands in
     * the account's balance, which is how a sandbox account gets money.
     */
    public function confirmPayment(string $id): Payment
    {
        return $this->connection->post('sandbox/payment/'.$id.'/confirm', [], Payment::from(...));
    }

    /**
     * Makes a payment overdue without waiting for its due date.
     */
    public function overduePayment(string $id): Payment
    {
        return $this->connection->post('sandbox/payment/'.$id.'/overdue', [], Payment::from(...));
    }
}
