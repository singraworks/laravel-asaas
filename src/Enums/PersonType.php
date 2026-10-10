<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

/**
 * What Asaas inferred from the customer's document: a CPF makes an
 * individual, a CNPJ a company.
 */
enum PersonType: string
{
    case Individual = 'FISICA';
    case Company = 'JURIDICA';
}
