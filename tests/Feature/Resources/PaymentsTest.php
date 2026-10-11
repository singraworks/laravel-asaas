<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Data\Callback;
use SingraWorks\LaravelAsaas\Data\CreatePayment;
use SingraWorks\LaravelAsaas\Data\CreditCardSummary;
use SingraWorks\LaravelAsaas\Data\Discount;
use SingraWorks\LaravelAsaas\Data\Fine;
use SingraWorks\LaravelAsaas\Data\IdentificationField;
use SingraWorks\LaravelAsaas\Data\Interest;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Data\Payment;
use SingraWorks\LaravelAsaas\Data\PaymentFilters;
use SingraWorks\LaravelAsaas\Data\PixQrCode;
use SingraWorks\LaravelAsaas\Data\ReceiveInCash;
use SingraWorks\LaravelAsaas\Data\Refund;
use SingraWorks\LaravelAsaas\Data\RefundedSplit;
use SingraWorks\LaravelAsaas\Data\RefundPayment;
use SingraWorks\LaravelAsaas\Data\Split;
use SingraWorks\LaravelAsaas\Data\SplitRefund;
use SingraWorks\LaravelAsaas\Data\SplitRequest;
use SingraWorks\LaravelAsaas\Data\UpdatePayment;
use SingraWorks\LaravelAsaas\Enums\BillingType;
use SingraWorks\LaravelAsaas\Enums\CreditCardBrand;
use SingraWorks\LaravelAsaas\Enums\InvoiceStatus;
use SingraWorks\LaravelAsaas\Enums\PaymentStatus;
use SingraWorks\LaravelAsaas\Enums\RefundStatus;
use SingraWorks\LaravelAsaas\Enums\SplitStatus;
use SingraWorks\LaravelAsaas\Enums\ValueType;
use SingraWorks\LaravelAsaas\Exceptions\UnexpectedResponse;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Resources\Payments;
use SingraWorks\LaravelAsaas\Resources\Resource;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(
    Payments::class,
    Resource::class,
    Payment::class,
    CreatePayment::class,
    UpdatePayment::class,
    PaymentFilters::class,
    RefundPayment::class,
    ReceiveInCash::class,
    Discount::class,
    Fine::class,
    Interest::class,
    Callback::class,
    Split::class,
    SplitRequest::class,
    SplitRefund::class,
    Refund::class,
    RefundedSplit::class,
    PixQrCode::class,
    IdentificationField::class,
    CreditCardSummary::class,
);

it('creates a payment, sending dates and nested objects as Asaas expects them', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments' => Http::response(TestCase::fixture('payment'))]);

    $payment = Asaas::payments()->create(new CreatePayment(
        customer: 'cus_000005401844',
        billingType: BillingType::Pix,
        value: 129.9,
        dueDate: new DateTimeImmutable('2026-10-15'),
        description: 'Pedido 056984',
        externalReference: '056984',
        discount: new Discount(value: 10, type: ValueType::Percentage, dueDateLimitDays: 0),
        interest: new Interest(value: 2),
        fine: new Fine(value: 1),
        split: [new SplitRequest(walletId: '7bafd95a-e783-4a62-9be1-23999af742c6', fixedValue: 20.32)],
        callback: new Callback(successUrl: 'https://example.com/paid'),
    ));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === TestCase::SANDBOX.'/payments'
        && $request->data() === [
            'customer' => 'cus_000005401844',
            'billingType' => 'PIX',
            'value' => 129.9,
            'dueDate' => '2026-10-15',
            'description' => 'Pedido 056984',
            'externalReference' => '056984',
            'discount' => ['value' => 10.0, 'type' => 'PERCENTAGE', 'dueDateLimitDays' => 0],
            'interest' => ['value' => 2.0],
            'fine' => ['value' => 1.0],
            'split' => [['walletId' => '7bafd95a-e783-4a62-9be1-23999af742c6', 'fixedValue' => 20.32]],
            'callback' => ['successUrl' => 'https://example.com/paid'],
        ]);

    expect($payment)->toBeInstanceOf(Payment::class)
        ->and($payment->id)->toBe('pay_080225913252')
        ->and($payment->customer)->toBe('cus_000005401844')
        ->and($payment->billingType)->toBe(BillingType::Pix)
        ->and($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->value)->toBe(129.9)
        ->and($payment->netValue)->toBe(124.9)
        ->and($payment->dueDate->format('Y-m-d'))->toBe('2026-10-15')
        ->and($payment->paymentDate)->toBeNull()
        ->and($payment->invoiceUrl)->toBe('https://sandbox.asaas.com/i/080225913252')
        ->and($payment->discount)->toBeInstanceOf(Discount::class)
        ->and($payment->discount->value)->toBe(10.0)
        ->and($payment->discount->type)->toBe(ValueType::Percentage)
        ->and($payment->fine->value)->toBe(1.0)
        ->and($payment->interest->value)->toBe(2.0)
        ->and($payment->split)->toHaveCount(1)
        ->and($payment->split[0])->toBeInstanceOf(Split::class)
        ->and($payment->split[0]->status)->toBe(SplitStatus::Pending)
        ->and($payment->split[0]->totalValue)->toBe(20.32)
        ->and($payment->refunds)->toBeNull()
        ->and($payment->confirmedDate)->toBeNull()
        ->and($payment->lastInvoiceViewedDate)->toBeNull()
        ->and($payment->creditCard)->toBeNull()
        ->and($payment->deleted)->toBeFalse();
});

it('reads dates in São Paulo time, whatever the application zone', function (): void {
    expect(config('app.timezone'))->toBe('UTC');

    Http::fake([TestCase::SANDBOX.'/payments/pay_1/pixQrCode' => Http::response([
        'encodedImage' => 'iVBORw0KGgo=', 'payload' => '000201', 'expirationDate' => '2026-10-15 23:59:59',
    ])]);

    $expiresAt = Asaas::payments()->pixQrCode('pay_1')->expirationDate;

    expect($expiresAt->getTimezone()->getName())->toBe(AsaasClient::TIMEZONE)
        ->and($expiresAt->format('Y-m-d H:i:s'))->toBe('2026-10-15 23:59:59')
        ->and($expiresAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'))->toBe('2026-10-16 02:59:59');
});

it('reads a paid card payment with refunds', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments/pay_1' => Http::response([
        'id' => 'pay_1', 'dateCreated' => '2026-10-01', 'customer' => 'cus_1', 'value' => 50, 'netValue' => 48.5,
        'billingType' => 'CREDIT_CARD', 'status' => 'REFUNDED', 'dueDate' => '2026-10-15', 'paymentDate' => '2026-10-02',
        'creditCard' => ['creditCardNumber' => '8829', 'creditCardBrand' => 'VISA', 'creditCardToken' => null],
        'refunds' => [[
            'dateCreated' => '2026-10-18 10:19:06', 'status' => 'DONE', 'value' => 50, 'description' => 'Pedido cancelado',
            'effectiveDate' => null, 'refundedSplits' => [['id' => 's_1', 'value' => 10, 'done' => true]],
        ]],
    ])]);

    $payment = Asaas::payments()->find('pay_1');

    expect($payment->value)->toBe(50.0)
        ->and($payment->paymentDate->format('Y-m-d'))->toBe('2026-10-02')
        ->and($payment->creditCard)->toBeInstanceOf(CreditCardSummary::class)
        ->and($payment->creditCard->creditCardBrand)->toBe(CreditCardBrand::Visa)
        ->and($payment->refunds)->toHaveCount(1)
        ->and($payment->refunds[0])->toBeInstanceOf(Refund::class)
        ->and($payment->refunds[0]->status)->toBe(RefundStatus::Done)
        ->and($payment->refunds[0]->dateCreated->format('Y-m-d H:i'))->toBe('2026-10-18 10:19')
        ->and($payment->refunds[0]->refundedSplits[0])->toBeInstanceOf(RefundedSplit::class)
        ->and($payment->refunds[0]->refundedSplits[0]->done)->toBeTrue();
});

it('updates a payment, always sending the three fields Asaas requires', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments/pay_080225913252' => Http::response(TestCase::fixture('payment'))]);

    Asaas::payments()->update('pay_080225913252', new UpdatePayment(
        billingType: BillingType::Boleto,
        value: 150,
        dueDate: new DateTimeImmutable('2026-11-01'),
        description: 'Novo prazo',
    ));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === TestCase::SANDBOX.'/payments/pay_080225913252'
        && $request->data() === ['billingType' => 'BOLETO', 'value' => 150.0, 'dueDate' => '2026-11-01', 'description' => 'Novo prazo']);
});

it('deletes and restores a payment', function (): void {
    Http::fake([
        TestCase::SANDBOX.'/payments/pay_1' => Http::response(['deleted' => true, 'id' => 'pay_1']),
        TestCase::SANDBOX.'/payments/pay_1/restore' => Http::response(TestCase::fixture('payment')),
    ]);

    Asaas::payments()->delete('pay_1');
    $restored = Asaas::payments()->restore('pay_1');

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->method() === 'DELETE' && $request->url() === TestCase::SANDBOX.'/payments/pay_1',
        fn (Request $request): bool => $request->method() === 'POST' && $request->url() === TestCase::SANDBOX.'/payments/pay_1/restore',
    ]);

    expect($restored->deleted)->toBeFalse();
});

it('reads the status alone', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments/pay_1/status' => Http::response(['status' => 'RECEIVED'])]);

    expect(Asaas::payments()->status('pay_1'))->toBe(PaymentStatus::Received);
});

it('treats a status body without a status as unreadable', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments/pay_1/status' => Http::response(['object' => 'payment'])]);

    expect(fn () => Asaas::payments()->status('pay_1'))->toThrow(UnexpectedResponse::class, 'The body carries no status.');
});

it('refunds the whole payment with an empty body', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments/pay_1/refund' => Http::response(TestCase::fixture('payment'))]);

    Asaas::payments()->refund('pay_1');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === TestCase::SANDBOX.'/payments/pay_1/refund'
        && $request->data() === []);
});

it('refunds part of a payment, naming the splits it comes from', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments/pay_1/refund' => Http::response(TestCase::fixture('payment'))]);

    Asaas::payments()->refund('pay_1', new RefundPayment(value: 5, description: 'Valor a mais', splitRefunds: [new SplitRefund(id: 's_1', value: 2.5)]));

    Http::assertSent(fn (Request $request): bool => $request->data() === [
        'value' => 5.0,
        'description' => 'Valor a mais',
        'splitRefunds' => [['id' => 's_1', 'value' => 2.5]],
    ]);
});

it('fetches the Pix QR code', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments/pay_1/pixQrCode' => Http::response([
        'encodedImage' => 'iVBORw0KGgo=',
        'payload' => '00020101021226730014br.gov.bcb.pix',
        'expirationDate' => '2026-10-15 23:59:59',
        'description' => null,
    ])]);

    $qrCode = Asaas::payments()->pixQrCode('pay_1');

    expect($qrCode)->toBeInstanceOf(PixQrCode::class)
        ->and($qrCode->encodedImage)->toBe('iVBORw0KGgo=')
        ->and($qrCode->payload)->toBe('00020101021226730014br.gov.bcb.pix')
        ->and($qrCode->expirationDate->format('Y-m-d H:i:s'))->toBe('2026-10-15 23:59:59')
        ->and($qrCode->description)->toBeNull();
});

it('fetches the boleto identification field', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments/pay_1/identificationField' => Http::response([
        'identificationField' => '00190000090275928800021932978170187890000005000',
        'nossoNumero' => '6543',
        'barCode' => '00191878900000050000000002759288002193297817',
    ])]);

    $field = Asaas::payments()->identificationField('pay_1');

    expect($field)->toBeInstanceOf(IdentificationField::class)
        ->and($field->identificationField)->toBe('00190000090275928800021932978170187890000005000')
        ->and($field->nossoNumero)->toBe('6543')
        ->and($field->barCode)->toBe('00191878900000050000000002759288002193297817');
});

it('confirms a receipt in cash and undoes it', function (): void {
    Http::fake([
        TestCase::SANDBOX.'/payments/pay_1/receiveInCash' => Http::response(['status' => 'RECEIVED_IN_CASH'] + TestCase::fixture('payment')),
        TestCase::SANDBOX.'/payments/pay_1/undoReceivedInCash' => Http::response(TestCase::fixture('payment')),
    ]);

    $received = Asaas::payments()->receiveInCash('pay_1', new ReceiveInCash(paymentDate: new DateTimeImmutable('2026-10-10'), value: 129.9, notifyCustomer: false));
    $undone = Asaas::payments()->undoReceiveInCash('pay_1');

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/payments/pay_1/receiveInCash'
            && $request->data() === ['paymentDate' => '2026-10-10', 'value' => 129.9, 'notifyCustomer' => false],
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/payments/pay_1/undoReceivedInCash'
            && $request->data() === [],
    ]);

    expect($received->status)->toBe(PaymentStatus::ReceivedInCash)
        ->and($undone->status)->toBe(PaymentStatus::Pending);
});

it('lists one page, turning range filters into Asaas bounds', function (): void {
    Http::fake([TestCase::SANDBOX.'/payments*' => Http::response([
        'object' => 'list', 'hasMore' => false, 'totalCount' => 1, 'limit' => 10, 'offset' => 0, 'data' => [TestCase::fixture('payment')],
    ])]);

    $page = Asaas::payments()->list(new PaymentFilters(
        customer: 'cus_1',
        billingType: BillingType::Boleto,
        status: PaymentStatus::Overdue,
        invoiceStatus: InvoiceStatus::Authorized,
        anticipated: false,
        dueDateFrom: new DateTimeImmutable('2026-10-01'),
        dueDateTo: new DateTimeImmutable('2026-10-31'),
    ), limit: 10);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === TestCase::SANDBOX.'/payments?customer=cus_1&billingType=BOLETO&status=OVERDUE&invoiceStatus=AUTHORIZED&anticipated=false&dueDate%5Bge%5D=2026-10-01&dueDate%5Ble%5D=2026-10-31&offset=0&limit=10');

    expect($page)->toBeInstanceOf(Page::class)
        ->and($page->items[0])->toBeInstanceOf(Payment::class)
        ->and($page->totalCount)->toBe(1);
});

it('walks every page lazily through a cursor', function (): void {
    $payment = static fn (string $id): array => ['id' => $id] + TestCase::fixture('payment');
    $page = static fn (array $data, int $offset, bool $hasMore): array => [
        'object' => 'list', 'hasMore' => $hasMore, 'totalCount' => 3, 'limit' => 100, 'offset' => $offset, 'data' => $data,
    ];

    Http::fake([TestCase::SANDBOX.'/payments*' => Http::sequence()
        ->push($page([$payment('pay_1'), $payment('pay_2')], 0, true))
        ->push($page([$payment('pay_3')], 100, false)),
    ]);

    $ids = Asaas::payments()->cursor()->map(fn (Payment $payment): string => $payment->id)->all();

    expect($ids)->toBe(['pay_1', 'pay_2', 'pay_3']);

    Http::assertSentInOrder([
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/payments?offset=0&limit=100',
        fn (Request $request): bool => $request->url() === TestCase::SANDBOX.'/payments?offset=100&limit=100',
    ]);
});
