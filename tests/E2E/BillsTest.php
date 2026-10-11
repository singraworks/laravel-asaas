<?php

declare(strict_types=1);

use SingraWorks\LaravelAsaas\Data\CreateBill;
use SingraWorks\LaravelAsaas\Enums\BillStatus;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Tests\E2E\E2ETestCase;

/**
 * Pays a boleto named by ASAAS_E2E_BILL_IDENTIFICATION_FIELD out of the
 * sandbox balance, from simulation to cancellation. The boleto comes from
 * the sandbox panel: one the API issues can wait minutes to be registered
 * with the banking network, and only a registered one can be paid. Bills
 * cannot be deleted, so each run leaves one, cancelled or paid, and a paid
 * line cannot be paid again.
 */
it('pays a boleto out of the balance, from simulation to cancellation', function (): void {
    $line = self::billIdentificationField();

    if ($line === null) {
        $this->markTestSkipped(E2ETestCase::BILL_LINE_VARIABLE.' is not set; export the digitable line of a sandbox boleto to run the bill test.');
    }

    $reference = self::reference();

    $simulation = Asaas::bills()->simulate($line);

    expect($simulation->bankSlipInfo)->not->toBeNull()
        ->and($simulation->bankSlipInfo->value)->toBeGreaterThan(0)
        ->and($simulation->bankSlipInfo->identificationField)->not->toBe('')
        ->and($simulation->minimumScheduleDate)->not->toBeNull();

    expect(Asaas::finance()->balance())->toBeGreaterThanOrEqual($simulation->bankSlipInfo->value + $simulation->fee);

    $bill = Asaas::bills()->pay(new CreateBill(
        identificationField: $line,
        description: 'E2E '.$reference,
        externalReference: $reference,
    ));

    expect($bill->id)->not->toBe('')
        ->and($bill->value)->toBe($simulation->bankSlipInfo->value)
        ->and($bill->identificationField)->not->toBe('')
        ->and($bill->externalReference)->toBe($reference)
        ->and($bill->status->isFinal())->toBeFalse();

    expect(Asaas::bills()->find($bill->id)->id)->toBe($bill->id)
        ->and(Asaas::bills()->list($bill->status)->items)->toContainOnlyInstancesOf($bill::class);

    $mine = array_values(array_filter(Asaas::bills()->list(limit: 100)->items, fn ($listed): bool => $listed->id === $bill->id));

    expect($mine)->toHaveCount(1);

    if ($bill->canBeCancelled) {
        $cancelled = Asaas::bills()->cancel($bill->id);

        expect($cancelled->status)->toBe(BillStatus::Cancelled)
            ->and($cancelled->canBeCancelled)->toBeFalse();
    } else {
        fwrite(STDERR, sprintf("\nThe bill came back %s and could not be cancelled; it stays in the sandbox and its line is spent.\n", $bill->status->value));
    }
});
