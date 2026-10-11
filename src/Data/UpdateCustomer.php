<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use SingraWorks\BrFields\Documents\Cnpj;
use SingraWorks\BrFields\Documents\Cpf;
use SingraWorks\LaravelAsaas\Support\Document;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * The body of `PUT /customers/{id}`. Asaas updates only the fields it
 * receives, so everything is `Optional` and only what is set goes out.
 * Kept apart from `CreateCustomer`, whose `name` and `cpfCnpj` are required.
 */
final class UpdateCustomer extends Data
{
    /**
     * @param list<string>|Optional $groupNames
     */
    public function __construct(
        public string|Optional $name = new Optional,
        #[WithTransformer(Document::class)]
        public Cpf|Cnpj|Optional $cpfCnpj = new Optional,
        public string|Optional $email = new Optional,
        public string|Optional $phone = new Optional,
        public string|Optional $mobilePhone = new Optional,
        public string|Optional $address = new Optional,
        public string|Optional $addressNumber = new Optional,
        public string|Optional $complement = new Optional,
        public string|Optional $province = new Optional,
        public string|Optional $postalCode = new Optional,
        public string|Optional $externalReference = new Optional,
        public bool|Optional $notificationDisabled = new Optional,
        public string|Optional $additionalEmails = new Optional,
        public string|Optional $municipalInscription = new Optional,
        public string|Optional $stateInscription = new Optional,
        public string|Optional $observations = new Optional,
        public string|Optional $groupName = new Optional,
        public array|Optional $groupNames = new Optional,
        public string|Optional $company = new Optional,
        public bool|Optional $foreignCustomer = new Optional,
    ) {}
}
