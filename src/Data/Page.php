<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use ArrayIterator;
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

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
