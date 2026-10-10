<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\Data\CreateCustomer;
use SingraWorks\LaravelAsaas\Data\Customer;
use SingraWorks\LaravelAsaas\Data\CustomerFilters;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\UpdateCustomer;
use SingraWorks\LaravelAsaas\Enums\PersonType;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Resources\Customers;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(Customers::class, Customer::class, CreateCustomer::class, UpdateCustomer::class, CustomerFilters::class, Page::class);

it('creates a customer, sending only the fields that were set', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers' => Http::response(TestCase::fixture('customer'))]);

    $customer = Asaas::customers()->create(new CreateCustomer(
        name: 'John Doe',
        cpfCnpj: '24971563792',
        email: 'john.doe@asaas.com.br',
        notificationDisabled: false,
        groupNames: ['vip'],
    ));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === TestCase::SANDBOX.'/customers'
        && $request->data() === [
            'name' => 'John Doe',
            'cpfCnpj' => '24971563792',
            'email' => 'john.doe@asaas.com.br',
            'notificationDisabled' => false,
            'groupNames' => ['vip'],
        ]);

    expect($customer)->toBeInstanceOf(Customer::class)
        ->and($customer->id)->toBe('cus_000005401844')
        ->and($customer->name)->toBe('John Doe')
        ->and($customer->dateCreated->format('Y-m-d'))->toBe('2024-07-12')
        ->and($customer->city)->toBe(12565)
        ->and($customer->cityName)->toBe('São Paulo')
        ->and($customer->personType)->toBe(PersonType::Individual)
        ->and($customer->deleted)->toBeFalse()
        ->and($customer->foreignCustomer)->toBeFalse();
});

it('finds a customer by id with an empty body', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_000005401844' => Http::response(TestCase::fixture('customer'))]);

    $customer = Asaas::customers()->find('cus_000005401844');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === TestCase::SANDBOX.'/customers/cus_000005401844'
        && $request->body() === '');

    expect($customer->email)->toBe('john.doe@asaas.com.br');
});

it('reads a customer Asaas returned with few fields', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response([
        'object' => 'customer',
        'id' => 'cus_1',
        'dateCreated' => '2026-06-30',
        'name' => 'Example Customer',
        'cpfCnpj' => '12345678909',
        'deleted' => false,
    ])]);

    $customer = Asaas::customers()->find('cus_1');

    expect($customer->email)->toBeNull()
        ->and($customer->city)->toBeNull()
        ->and($customer->personType)->toBeNull()
        ->and($customer->notificationDisabled)->toBeFalse();
});

it('updates only the fields given', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_000005401844' => Http::response(TestCase::fixture('customer'))]);

    $customer = Asaas::customers()->update('cus_000005401844', new UpdateCustomer(email: 'new@example.com'));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === TestCase::SANDBOX.'/customers/cus_000005401844'
        && $request->data() === ['email' => 'new@example.com']);

    expect($customer->id)->toBe('cus_000005401844');
});

it('deletes a customer', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_000005401844' => Http::response(['deleted' => true, 'id' => 'cus_000005401844'])]);

    Asaas::customers()->delete('cus_000005401844');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE'
        && $request->url() === TestCase::SANDBOX.'/customers/cus_000005401844');
});

it('restores a deleted customer', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_000005401844/restore' => Http::response(TestCase::fixture('customer'))]);

    $customer = Asaas::customers()->restore('cus_000005401844');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === TestCase::SANDBOX.'/customers/cus_000005401844/restore');

    expect($customer->deleted)->toBeFalse();
});

it('lists one page with the filters as query parameters', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers*' => Http::response([
        'object' => 'list',
        'hasMore' => true,
        'totalCount' => 42,
        'limit' => 1,
        'offset' => 5,
        'data' => [TestCase::fixture('customer')],
    ])]);

    $page = Asaas::customers()->list(new CustomerFilters(email: 'john.doe@asaas.com.br', groupName: 'vip'), limit: 1, offset: 5);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === TestCase::SANDBOX.'/customers?email=john.doe%40asaas.com.br&groupName=vip&offset=5&limit=1');

    expect($page)->toBeInstanceOf(Page::class)
        ->and($page->totalCount)->toBe(42)
        ->and($page->hasMore)->toBeTrue()
        ->and($page->limit)->toBe(1)
        ->and($page->offset)->toBe(5)
        ->and($page->items)->toHaveCount(1)
        ->and($page->items[0])->toBeInstanceOf(Customer::class)
        ->and(count($page))->toBe(1)
        ->and(iterator_to_array($page))->toBe($page->items);
});

it('lists without filters or limit, letting Asaas pick the page size', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers*' => Http::response([
        'object' => 'list', 'hasMore' => false, 'totalCount' => 0, 'limit' => 10, 'offset' => 0, 'data' => [],
    ])]);

    $page = Asaas::customers()->list();

    Http::assertSent(fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/customers?offset=0');

    expect($page->items)->toBe([])
        ->and($page->hasMore)->toBeFalse();
});

it('walks every page lazily through a cursor', function (): void {
    $customer = static fn (string $id): array => ['id' => $id] + TestCase::fixture('customer');
    $page = static fn (array $data, int $offset, bool $hasMore): array => [
        'object' => 'list', 'hasMore' => $hasMore, 'totalCount' => 3, 'limit' => 100, 'offset' => $offset, 'data' => $data,
    ];

    Http::fake([TestCase::SANDBOX.'/customers*' => Http::sequence()
        ->push($page([$customer('cus_1'), $customer('cus_2')], 0, true))
        ->push($page([$customer('cus_3')], 100, false)),
    ]);

    $cursor = Asaas::customers()->cursor(new CustomerFilters(groupName: 'vip'));

    Http::assertNothingSent();

    expect($cursor->map(fn (Customer $customer): string => $customer->id)->all())->toBe(['cus_1', 'cus_2', 'cus_3']);

    Http::assertSentCount(2);
    Http::assertSentInOrder([
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/customers?groupName=vip&offset=0&limit=100',
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/customers?groupName=vip&offset=100&limit=100',
    ]);
});

it('stops the cursor after the first page when there is no more', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers*' => Http::response([
        'object' => 'list', 'hasMore' => false, 'totalCount' => 1, 'limit' => 100, 'offset' => 0, 'data' => [TestCase::fixture('customer')],
    ])]);

    expect(Asaas::customers()->cursor()->count())->toBe(1);

    Http::assertSentCount(1);
});
