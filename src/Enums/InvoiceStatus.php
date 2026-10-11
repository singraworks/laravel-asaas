<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

/**
 * Where the fiscal invoice (nota fiscal) of a payment stands. A list
 * filter only.
 */
enum InvoiceStatus: string
{
    case Scheduled = 'SCHEDULED';
    case Authorized = 'AUTHORIZED';
    case ProcessingCancellation = 'PROCESSING_CANCELLATION';
    case Canceled = 'CANCELED';
    case CancellationDenied = 'CANCELLATION_DENIED';
    case Error = 'ERROR';
}
