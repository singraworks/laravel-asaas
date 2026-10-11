<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Resources;

use UnexpectedValueException;

/**
 * The `/finance` endpoints about the account's own money. Only the balance
 * so far.
 */
final readonly class Finance extends Resource
{
    /**
     * What the account holds right now, in reais.
     */
    public function balance(): float
    {
        return $this->connection->get('finance/balance', [], static function (array $body): float {
            $balance = $body['balance'] ?? null;

            if (! is_int($balance) && ! is_float($balance)) {
                throw new UnexpectedValueException('The body carries no balance.');
            }

            return $balance;
        });
    }
}
