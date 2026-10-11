<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\AsaasClient;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

/**
 * What paying a boleto would cost and when it could happen, before any
 * money moves. `bankSlipInfo` is null when Asaas could not read the line.
 */
final class BillSimulation extends Data
{
    public function __construct(
        public float $fee,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $minimumScheduleDate = null,
        public ?BankSlipInfo $bankSlipInfo = null,
    ) {}
}
