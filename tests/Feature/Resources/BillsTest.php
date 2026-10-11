<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use SingraWorks\BrFields\Documents\Cnpj;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Data\BankSlipInfo;
use SingraWorks\LaravelAsaas\Data\Bill;
use SingraWorks\LaravelAsaas\Data\BillSimulation;
use SingraWorks\LaravelAsaas\Data\CreateBill;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Enums\BillStatus;
use SingraWorks\LaravelAsaas\Exceptions\UnexpectedResponse;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Resources\Bills;
use SingraWorks\LaravelAsaas\Resources\Finance;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(Bills::class, Finance::class, AsaasClient::class, Bill::class, CreateBill::class, BillSimulation::class, BankSlipInfo::class, BillStatus::class);

/**
 * @param list<array<string, mixed>> $data
 * @return array<string, mixed>
 */
function billPage(array $data, int $offset = 0, bool $hasMore = false): array
{
    return ['object' => 'list', 'hasMore' => $hasMore, 'totalCount' => count($data), 'limit' => 100, 'offset' => $offset, 'data' => $data];
}

it('pays a bill, sending only what is set, under either name', function (): void {
    Http::fake([TestCase::SANDBOX.'/bill' => Http::response(TestCase::fixture('bill'))]);

    $bill = Asaas::bills()->pay(new CreateBill(
        identificationField: '03399.77779 29900.000000 04751.101017 1 81510000002990',
        scheduleDate: new DateTimeImmutable('2026-10-13'),
        description: 'Celular 10/2026',
        externalReference: 'ap-4411',
    ));
    Asaas::bills()->create(new CreateBill(identificationField: '03399.77779 29900.000000 04751.101017 1 81510000002990', value: 29.9, dueDate: new DateTimeImmutable('2026-10-31'), discount: 1, interest: 0.5, fine: 0.25));

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === TestCase::SANDBOX.'/bill'
            && $request->data() === [
                'identificationField' => '03399.77779 29900.000000 04751.101017 1 81510000002990',
                'scheduleDate' => '2026-10-13',
                'description' => 'Celular 10/2026',
                'externalReference' => 'ap-4411',
            ],
        fn (Request $request): bool => $request->data() === [
            'identificationField' => '03399.77779 29900.000000 04751.101017 1 81510000002990',
            'value' => 29.9,
            'dueDate' => '2026-10-31',
            'discount' => 1.0,
            'interest' => 0.5,
            'fine' => 0.25,
        ],
    ]);

    expect($bill)->toBeInstanceOf(Bill::class)
        ->and($bill->id)->toBe('f1bce822-6f37-4905-8de8-f1af9f2f4bab')
        ->and($bill->status)->toBe(BillStatus::Pending)
        ->and($bill->value)->toBe(29.9)
        ->and($bill->fee)->toBe(1.99)
        ->and($bill->discount)->toBe(0.0)
        ->and($bill->dueDate->format('Y-m-d'))->toBe('2026-10-31')
        ->and($bill->scheduleDate->format('Y-m-d'))->toBe('2026-10-13')
        ->and($bill->scheduleDate->getTimezone()->getName())->toBe('America/Sao_Paulo')
        ->and($bill->paymentDate)->toBeNull()
        ->and($bill->description)->toBe('Celular 10/2026')
        ->and($bill->externalReference)->toBe('ap-4411')
        ->and($bill->canBeCancelled)->toBeTrue()
        ->and($bill->failReasons)->toBeNull();
});

it('reads a failed bill with its reasons, and a paid one with its receipt', function (): void {
    Http::fake([
        TestCase::SANDBOX.'/bill/failed' => Http::response([...TestCase::fixture('bill'), 'status' => 'FAILED', 'failReasons' => ['Saldo insuficiente.'], 'canBeCancelled' => false]),
        TestCase::SANDBOX.'/bill/paid' => Http::response([...TestCase::fixture('bill'), 'status' => 'PAID', 'paymentDate' => '2026-10-13', 'transactionReceiptUrl' => 'https://www.asaas.com/comprovantes/00016578']),
    ]);

    $failed = Asaas::bills()->find('failed');
    $paid = Asaas::bills()->find('paid');

    expect($failed->status)->toBe(BillStatus::Failed)
        ->and($failed->failReasons)->toBe(['Saldo insuficiente.'])
        ->and($failed->canBeCancelled)->toBeFalse()
        ->and($paid->status)->toBe(BillStatus::Paid)
        ->and($paid->paymentDate->format('Y-m-d'))->toBe('2026-10-13')
        ->and($paid->transactionReceiptUrl)->toBe('https://www.asaas.com/comprovantes/00016578');
});

it('tells the conclusive statuses from the ones still moving', function (BillStatus $status, bool $final): void {
    expect($status->isFinal())->toBe($final);
})->with([
    [BillStatus::Pending, false],
    [BillStatus::BankProcessing, false],
    [BillStatus::AwaitingCheckoutRiskAnalysisRequest, false],
    [BillStatus::Paid, true],
    [BillStatus::Failed, true],
    [BillStatus::Cancelled, true],
    [BillStatus::Refunded, true],
]);

it('simulates a payment from a digitable line or a bar code, reading the boleto back', function (): void {
    Http::fake([TestCase::SANDBOX.'/bill/simulate' => Http::response(TestCase::fixture('bill-simulation'))]);

    $simulation = Asaas::bills()->simulate('03399.77779 29900.000000 04751.101017 1 81510000002990');
    Asaas::bills()->simulate(barCode: '03398151000000029907777929900000000475110101');

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === TestCase::SANDBOX.'/bill/simulate'
            && $request->data() === ['identificationField' => '03399.77779 29900.000000 04751.101017 1 81510000002990'],
        fn (Request $request): bool => $request->data() === ['barCode' => '03398151000000029907777929900000000475110101'],
    ]);

    expect($simulation)->toBeInstanceOf(BillSimulation::class)
        ->and($simulation->fee)->toBe(1.99)
        ->and($simulation->minimumScheduleDate->format('Y-m-d'))->toBe('2026-10-13')
        ->and($simulation->bankSlipInfo)->toBeInstanceOf(BankSlipInfo::class)
        ->and($simulation->bankSlipInfo->value)->toBe(29.9)
        ->and($simulation->bankSlipInfo->dueDate->format('Y-m-d'))->toBe('2026-10-31')
        ->and($simulation->bankSlipInfo->bank)->toBe('033')
        ->and($simulation->bankSlipInfo->beneficiaryCpfCnpj)->toBeInstanceOf(Cnpj::class)
        ->and($simulation->bankSlipInfo->beneficiaryCpfCnpj->value())->toBe('19540550000121')
        ->and($simulation->bankSlipInfo->beneficiaryName)->toBe('ASAAS GESTAO FINANCEIRA S.A.')
        ->and($simulation->bankSlipInfo->allowChangeValue)->toBeFalse()
        ->and($simulation->bankSlipInfo->minValue)->toBe(29.9)
        ->and($simulation->bankSlipInfo->originalValue)->toBe(29.9)
        ->and($simulation->bankSlipInfo->isOverdue)->toBeFalse();
});

it('reads a simulation Asaas could not fill in', function (): void {
    Http::fake([TestCase::SANDBOX.'/bill/simulate' => Http::response(['fee' => 0, 'minimumScheduleDate' => null, 'bankSlipInfo' => null])]);

    $simulation = Asaas::bills()->simulate('nonsense');

    expect($simulation->fee)->toBe(0.0)
        ->and($simulation->minimumScheduleDate)->toBeNull()
        ->and($simulation->bankSlipInfo)->toBeNull();
});

it('cancels a bill', function (): void {
    Http::fake([TestCase::SANDBOX.'/bill/f1bce822-6f37-4905-8de8-f1af9f2f4bab/cancel' => Http::response([...TestCase::fixture('bill'), 'status' => 'CANCELLED', 'canBeCancelled' => false])]);

    $bill = Asaas::bills()->cancel('f1bce822-6f37-4905-8de8-f1af9f2f4bab');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === TestCase::SANDBOX.'/bill/f1bce822-6f37-4905-8de8-f1af9f2f4bab/cancel');

    expect($bill->status)->toBe(BillStatus::Cancelled)
        ->and($bill->canBeCancelled)->toBeFalse();
});

it('lists one page, by status when asked', function (): void {
    Http::fake([TestCase::SANDBOX.'/bill*' => Http::response(billPage([TestCase::fixture('bill')]))]);

    $page = Asaas::bills()->list();
    Asaas::bills()->list(BillStatus::Paid, limit: 10, offset: 20);

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->method() === 'GET' && $request->url() === TestCase::SANDBOX.'/bill?offset=0',
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/bill?offset=20&status=PAID&limit=10',
    ]);

    expect($page)->toBeInstanceOf(Page::class)
        ->and($page->items[0])->toBeInstanceOf(Bill::class)
        ->and($page->totalCount)->toBe(1);
});

it('walks every page lazily through a cursor', function (): void {
    $bill = static fn (string $id): array => ['id' => $id] + TestCase::fixture('bill');

    Http::fake([TestCase::SANDBOX.'/bill*' => Http::sequence()
        ->push(billPage([$bill('b_1'), $bill('b_2')], 0, true))
        ->push(billPage([$bill('b_3')], 100)),
    ]);

    $ids = Asaas::bills()->cursor(BillStatus::Pending)->map(fn (Bill $bill): string => $bill->id)->all();

    expect($ids)->toBe(['b_1', 'b_2', 'b_3']);

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/bill?offset=0&status=PENDING&limit=100',
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/bill?offset=100&status=PENDING&limit=100',
    ]);
});

it('reads the account balance', function (): void {
    Http::fake([TestCase::SANDBOX.'/finance/balance' => Http::sequence()->push(['balance' => 5210.96])->push(['balance' => 0])->push(['object' => 'balance'])]);

    expect(Asaas::finance()->balance())->toBe(5210.96)
        ->and(Asaas::finance()->balance())->toBe(0.0);

    expect(fn (): float => Asaas::finance()->balance())->toThrow(UnexpectedResponse::class, 'carries no balance');
});
