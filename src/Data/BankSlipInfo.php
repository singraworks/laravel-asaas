<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\BrFields\Documents\Cnpj;
use SingraWorks\BrFields\Documents\Cpf;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Support\Document;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

/**
 * What a boleto says about itself, as `Bills::simulate()` reads it from
 * the digitable line: who issued it, what it is worth today, and whether
 * the amount may be changed.
 */
final class BankSlipInfo extends Data
{
    public function __construct(
        public string $identificationField,
        public float $value,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $dueDate = null,
        public ?string $companyName = null,
        public ?string $bank = null,
        #[WithCast(Document::class)]
        public Cpf|Cnpj|null $beneficiaryCpfCnpj = null,
        public ?string $beneficiaryName = null,
        public bool $allowChangeValue = false,
        public ?float $minValue = null,
        public ?float $maxValue = null,
        public float $discountValue = 0,
        public float $interestValue = 0,
        public float $fineValue = 0,
        public ?float $originalValue = null,
        public float $totalDiscountValue = 0,
        public float $totalAdditionalValue = 0,
        public float $totalPaidValue = 0,
        public bool $isOverdue = false,
    ) {}
}
