<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\InvoiceStatus;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * The filters `GET /payments` accepts. The `…From` and `…To` pairs become
 * Asaas's `field[ge]` and `field[le]` bounds, both inclusive.
 */
final class PaymentFilters extends Data
{
    public function __construct(
        public string|Optional $customer = new Optional,
        public string|Optional $customerGroupName = new Optional,
        public BillingType|Optional $billingType = new Optional,
        public PaymentStatus|Optional $status = new Optional,
        public string|Optional $subscription = new Optional,
        public string|Optional $installment = new Optional,
        public string|Optional $externalReference = new Optional,
        public InvoiceStatus|Optional $invoiceStatus = new Optional,
        public string|Optional $pixQrCodeId = new Optional,
        public string|Optional $checkoutSession = new Optional,
        public string|Optional $user = new Optional,
        public bool|Optional $anticipated = new Optional,
        public bool|Optional $anticipable = new Optional,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $paymentDate = new Optional,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $estimatedCreditDate = new Optional,
        #[MapOutputName('dateCreated[ge]')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $dateCreatedFrom = new Optional,
        #[MapOutputName('dateCreated[le]')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $dateCreatedTo = new Optional,
        #[MapOutputName('dueDate[ge]')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $dueDateFrom = new Optional,
        #[MapOutputName('dueDate[le]')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $dueDateTo = new Optional,
        #[MapOutputName('paymentDate[ge]')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $paymentDateFrom = new Optional,
        #[MapOutputName('paymentDate[le]')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $paymentDateTo = new Optional,
        #[MapOutputName('estimatedCreditDate[ge]')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $estimatedCreditDateFrom = new Optional,
        #[MapOutputName('estimatedCreditDate[le]')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public DateTimeImmutable|Optional $estimatedCreditDateTo = new Optional,
    ) {}
}
