<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use BackedEnum;
use SingraWorks\LaravelAsaas\Connection;
use Spatie\LaravelData\Data;

/**
 * What every resource shares: the connection it sends through, and the way
 * a request object becomes a body or query string.
 */
abstract readonly class Resource
{
    /**
     * The largest page Asaas serves; `cursor` walks a list in pages this size.
     */
    public const int MAX_LIMIT = 100;

    public function __construct(protected Connection $connection) {}

    /**
     * The fields a request object has set, keyed as Asaas expects them.
     * `Optional` fields are already gone; only named keys can remain. Enums
     * inside lists, which laravel-data leaves as objects, become their values.
     *
     * @return array<string, mixed>
     */
    protected function payload(Data $data): array
    {
        $payload = [];

        foreach ($data->toArray() as $field => $value) {
            if (is_string($field)) {
                $payload[$field] = self::scalars($value);
            }
        }

        return $payload;
    }

    private static function scalars(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if (is_array($value)) {
            return array_map(self::scalars(...), $value);
        }

        return $value;
    }
}
