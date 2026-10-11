<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests\Support;

use SingraWorks\LaravelAsaas\Account;
use SingraWorks\LaravelAsaas\AccountResolver;

/**
 * Accounts a test puts in a static array, standing in for a database.
 */
final class InMemoryAccountResolver implements AccountResolver
{
    /** @var array<string, Account> */
    public static array $accounts = [];

    public function find(string $name): ?Account
    {
        return self::$accounts[$name] ?? null;
    }
}
