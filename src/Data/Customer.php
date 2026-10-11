<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\BrFields\Documents\Cnpj;
use SingraWorks\BrFields\Documents\Cpf;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Enums\PersonType;
use SingraWorks\LaravelAsaas\Support\Document;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

/**
 * A customer as Asaas returns it. Fields Asaas leaves out of a response
 * arrive as null; `city` is Asaas's own city id, `cityName` the name.
 */
final class Customer extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d', timeZone: AsaasClient::TIMEZONE)]
        public DateTimeImmutable $dateCreated,
        public bool $deleted = false,
        #[WithCast(Document::class)]
        public Cpf|Cnpj|null $cpfCnpj = null,
        public ?PersonType $personType = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $mobilePhone = null,
        public ?string $address = null,
        public ?string $addressNumber = null,
        public ?string $complement = null,
        public ?string $province = null,
        public ?int $city = null,
        public ?string $cityName = null,
        public ?string $state = null,
        public ?string $country = null,
        public ?string $postalCode = null,
        public ?string $additionalEmails = null,
        public ?string $externalReference = null,
        public bool $notificationDisabled = false,
        public ?string $observations = null,
        public bool $foreignCustomer = false,
    ) {}
}
