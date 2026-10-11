<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * The body of `POST /payments/{id}/receiveInCash`: when and how much the
 * customer paid outside Asaas.
 */
final class ReceiveInCash extends Data
{
    public function __construct(
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable $paymentDate,
        public float $value,
        public bool|Optional $notifyCustomer = new Optional,
    ) {}
}
