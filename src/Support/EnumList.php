<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Support;

use BackedEnum;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;
use UnexpectedValueException;

/**
 * Reads a list of enum names into enum cases; laravel-data casts a single
 * enum on its own but leaves a list alone. A name the enum does not know is
 * an error, so a response is never silently narrower than what Asaas sent.
 */
final readonly class EnumList implements Cast
{
    /**
     * @param class-string<BackedEnum> $enum
     */
    public function __construct(private string $enum) {}

    /**
     * @param array<string, mixed> $properties
     * @param CreationContext<Data> $context
     * @return list<BackedEnum>
     */
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): array
    {
        if (! is_array($value)) {
            throw new UnexpectedValueException(sprintf('"%s" is not a list.', $property->name));
        }

        $cases = [];

        foreach ($value as $item) {
            if (! is_string($item) && ! is_int($item)) {
                throw new UnexpectedValueException(sprintf('"%s" holds something other than a name.', $property->name));
            }

            $cases[] = $this->enum::from($item);
        }

        return $cases;
    }
}
