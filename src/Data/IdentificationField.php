<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use Spatie\LaravelData\Data;

/**
 * The boleto's numbers: the typeable line (`identificationField`), the bar
 * code, and Asaas's own `nossoNumero`.
 */
final class IdentificationField extends Data
{
    public function __construct(
        public string $identificationField,
        public string $nossoNumero,
        public string $barCode,
    ) {}
}
