<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

/**
 * How a payment is settled. A request accepts `Undefined`, `Boleto`,
 * `CreditCard` and `Pix`; the others only appear on what Asaas returns, and
 * `ReceivedInCash` only in webhook payloads.
 */
enum BillingType: string
{
    case Undefined = 'UNDEFINED';
    case Boleto = 'BOLETO';
    case CreditCard = 'CREDIT_CARD';
    case DebitCard = 'DEBIT_CARD';
    case Transfer = 'TRANSFER';
    case Deposit = 'DEPOSIT';
    case Pix = 'PIX';
    case ReceivedInCash = 'RECEIVED_IN_CASH';
}
