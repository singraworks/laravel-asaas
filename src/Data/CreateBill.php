<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * The body of `POST /bill`. The digitable line is enough for most boletos;
 * `value` and `dueDate` are for the ones that do not carry them, such as
 * card statements. Without `scheduleDate` Asaas pays today, and an overdue
 * boleto cannot be scheduled at all. Send `discount`, `interest` and `fine`
 * only when they apply; utility bills and taxes refuse a discount.
 */
final class CreateBill extends Data
{
    public function __construct(
        public string $identificationField,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $scheduleDate = new Optional,
        public string|Optional $description = new Optional,
        public float|Optional $value = new Optional,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $dueDate = new Optional,
        public float|Optional $discount = new Optional,
        public float|Optional $interest = new Optional,
        public float|Optional $fine = new Optional,
        public string|Optional $externalReference = new Optional,
    ) {}
}
