<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use ArrayIterator;
use Closure;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * One page of an Asaas list: the items plus the envelope that says where
 * the page sits and whether another follows.
 *
 * @template T
 *
 * @implements IteratorAggregate<int, T>
 */
final readonly class Page implements Countable, IteratorAggregate
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public array $items,
        public int $totalCount,
        public bool $hasMore,
        public int $limit,
        public int $offset,
    ) {}

    /**
     * A page from the list envelope as Asaas sends it, each item mapped.
     *
     * @template U
     *
     * @param array<string, mixed> $body
     * @param Closure(array<string, mixed>): U $map
     * @return self<U>
     */
    public static function fromBody(array $body, Closure $map): self
    {
        /** @var array{data: list<array<string, mixed>>, totalCount: int, hasMore: bool, limit: int, offset: int} $envelope */
        $envelope = $body;

        return new self(
            array_map($map, $envelope['data']),
            $envelope['totalCount'],
            $envelope['hasMore'],
            $envelope['limit'],
            $envelope['offset'],
        );
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
