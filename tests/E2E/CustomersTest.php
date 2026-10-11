<?php

declare(strict_types=1);

use SingraWorks\LaravelAsaas\Data\CreateCustomer;
use SingraWorks\LaravelAsaas\Data\CustomerFilters;
use SingraWorks\LaravelAsaas\Data\UpdateCustomer;
use SingraWorks\LaravelAsaas\Enums\PersonType;
use SingraWorks\LaravelAsaas\Exceptions\NotFound;
use SingraWorks\LaravelAsaas\Exceptions\ValidationFailed;
use SingraWorks\LaravelAsaas\Facades\Asaas;

it('takes a customer through create, find, update, list, delete and restore', function (): void {
    $reference = self::reference();

    $created = Asaas::customers()->create(new CreateCustomer(
        name: 'E2E '.$reference,
        cpfCnpj: '24971563792',
        email: 'e2e@example.com',
        externalReference: $reference,
        notificationDisabled: true,
    ));
    $this->customers[] = $created->id;

    expect($created->id)->toStartWith('cus_')
        ->and($created->name)->toBe('E2E '.$reference)
        ->and($created->cpfCnpj)->toBe('24971563792')
        ->and($created->personType)->toBe(PersonType::Individual)
        ->and($created->externalReference)->toBe($reference)
        ->and($created->notificationDisabled)->toBeTrue()
        ->and($created->deleted)->toBeFalse();

    expect(Asaas::customers()->find($created->id)->email)->toBe('e2e@example.com');

    $updated = Asaas::customers()->update($created->id, new UpdateCustomer(email: 'e2e-updated@example.com'));

    expect($updated->id)->toBe($created->id)
        ->and($updated->email)->toBe('e2e-updated@example.com')
        ->and($updated->name)->toBe($created->name);

    $page = Asaas::customers()->list(new CustomerFilters(externalReference: $reference));

    expect($page)->toHaveCount(1)
        ->and($page->totalCount)->toBe(1)
        ->and($page->hasMore)->toBeFalse()
        ->and($page->items[0]->id)->toBe($created->id);

    Asaas::customers()->delete($created->id);

    expect(Asaas::customers()->find($created->id)->deleted)->toBeTrue();

    $restored = Asaas::customers()->restore($created->id);

    expect($restored->id)->toBe($created->id)
        ->and($restored->deleted)->toBeFalse();
});

it('reports an invalid CPF as ValidationFailed', function (): void {
    expect(fn () => Asaas::customers()->create(new CreateCustomer(name: 'E2E '.self::reference(), cpfCnpj: '11111111111')))
        ->toThrow(fn (ValidationFailed $exception) => expect($exception->errors())->not->toBeEmpty());
});

it('reports an unknown id as NotFound', function (): void {
    expect(fn () => Asaas::customers()->find('cus_000000000000'))->toThrow(NotFound::class);
});
