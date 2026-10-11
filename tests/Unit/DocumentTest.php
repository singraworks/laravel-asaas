<?php

declare(strict_types=1);

use SingraWorks\BrFields\Documents\Cnpj;
use SingraWorks\BrFields\Documents\Cpf;
use SingraWorks\BrFields\Enums\Reason;
use SingraWorks\BrFields\Exceptions\InvalidDocument;
use SingraWorks\LaravelAsaas\Support\Document;

mutates(Document::class);

it('tells a CPF from a CNPJ by length, whatever the punctuation', function (): void {
    expect(Document::from('249.715.637-92'))->toBeInstanceOf(Cpf::class)
        ->and(Document::from('24971563792'))->toBeInstanceOf(Cpf::class)
        ->and(Document::from('12.ABC.345/01DE-35'))->toBeInstanceOf(Cnpj::class)
        ->and(Document::from(' 12ABC34501DE35 '))->toBeInstanceOf(Cnpj::class);
});

it('lets the document it picked say what is wrong', function (): void {
    try {
        Document::from('249.715.637-9');
        $this->fail('InvalidDocument was not thrown.');
    } catch (InvalidDocument $invalidDocument) {
        expect($invalidDocument->reason)->toBe(Reason::WrongLength)
            ->and($invalidDocument->getMessage())->toContain('11');
    }

    try {
        Document::from('12.ABC.345/01DE-3');
        $this->fail('InvalidDocument was not thrown.');
    } catch (InvalidDocument $invalidDocument) {
        expect($invalidDocument->reason)->toBe(Reason::WrongLength)
            ->and($invalidDocument->getMessage())->toContain('14');
    }

    expect(fn (): Cpf|Cnpj => Document::from('111.111.111-11'))->toThrow(InvalidDocument::class);
});
