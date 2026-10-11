<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Support;

use SingraWorks\BrFields\Documents\Cnpj;
use SingraWorks\BrFields\Documents\Cpf;
use SingraWorks\BrFields\Exceptions\InvalidDocument;
use SingraWorks\BrFields\Support\Normalizer;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;
use UnexpectedValueException;

/**
 * A CPF or CNPJ on a `cpfCnpj` field: a `Cpf` or `Cnpj` value object in
 * PHP, the bare digits on the wire. Asaas keeps both kinds in one field,
 * so `from` tells them apart by length.
 */
final class Document implements Cast, Transformer
{
    /**
     * Eleven characters or fewer are read as a CPF, more as a CNPJ, so the
     * document's own rules report what is wrong with it.
     *
     * @throws InvalidDocument
     */
    public static function from(string $value): Cpf|Cnpj
    {
        return mb_strlen(Normalizer::strip($value)) <= 11 ? Cpf::from($value) : Cnpj::from($value);
    }

    /**
     * @param array<string, mixed> $properties
     * @param CreationContext<Data> $context
     */
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): Cpf|Cnpj|null
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new UnexpectedValueException('The document is not a string.');
        }

        return self::from($value);
    }

    public function transform(DataProperty $property, mixed $value, TransformationContext $context): mixed
    {
        return $value instanceof Cpf || $value instanceof Cnpj ? $value->value() : $value;
    }
}
