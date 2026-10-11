<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

/**
 * How far the handling of a received webhook got.
 */
enum ProcessingStatus: string
{
    /** Stored and queued; no listener has run yet. */
    case Pending = 'pending';

    /** A worker is dispatching it to the listeners right now. */
    case Processing = 'processing';

    /** Every listener ran without throwing. */
    case Processed = 'processed';

    /** A listener threw, or the job could not be queued; `exception` says which. */
    case Failed = 'failed';
}
