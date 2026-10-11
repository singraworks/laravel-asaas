<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Enums\RefundStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

/**
 * One refund of a payment, as Asaas returns it. `endToEndIdentifier` and
 * `effectiveDate` are filled for Pix only.
 */
final class Refund extends Data
{
    /**
     * @param null|list<RefundedSplit> $refundedSplits
     */
    public function __construct(
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d H:i:s', timeZone: AsaasClient::TIMEZONE)]
        public DateTimeImmutable $dateCreated,
        public RefundStatus $status,
        public float $value,
        public ?string $endToEndIdentifier = null,
        public ?string $description = null,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d H:i:s', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $effectiveDate = null,
        public ?string $transactionReceiptUrl = null,
        #[DataCollectionOf(RefundedSplit::class)]
        public ?array $refundedSplits = null,
    ) {}
}
