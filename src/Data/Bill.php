<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Enums\BillStatus;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

/**
 * A bill payment as Asaas returns it: a boleto the account pays out of its
 * balance, found by its digitable line. `discount`, `interest` and `fine`
 * are amounts here, not the rules a charge carries. `failReasons` is filled
 * on `Failed`; `transactionReceiptUrl` once paid.
 */
final class Bill extends Data
{
    /**
     * @param null|list<string> $failReasons
     */
    public function __construct(
        public string $id,
        public BillStatus $status,
        public float $value,
        public string $identificationField,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $dueDate = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $scheduleDate = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $paymentDate = null,
        public float $discount = 0,
        public float $interest = 0,
        public float $fine = 0,
        public float $fee = 0,
        public ?string $description = null,
        public ?string $companyName = null,
        public ?string $transactionReceiptUrl = null,
        public ?string $externalReference = null,
        public ?array $failReasons = null,
        public bool $canBeCancelled = false,
    ) {}
}
