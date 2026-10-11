<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

/**
 * How a webhook's queue delivers: one event at a time, in order, or in
 * parallel with no order promised.
 */
enum SendType: string
{
    case Sequentially = 'SEQUENTIALLY';
    case NonSequentially = 'NON_SEQUENTIALLY';
}
