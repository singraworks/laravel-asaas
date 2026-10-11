<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas;

use SensitiveParameter;
use SingraWorks\LaravelAsaas\Exceptions\SandboxOnly;
use SingraWorks\LaravelAsaas\Exceptions\UnknownAccount;
use SingraWorks\LaravelAsaas\Resources\Bills;
use SingraWorks\LaravelAsaas\Resources\Customers;
use SingraWorks\LaravelAsaas\Resources\Finance;
use SingraWorks\LaravelAsaas\Resources\Payments;
use SingraWorks\LaravelAsaas\Resources\Sandbox;
use SingraWorks\LaravelAsaas\Resources\Subscriptions;
use SingraWorks\LaravelAsaas\Resources\Webhooks;

/**
 * Entry point: one resource per Asaas API section, on the default account
 * or on another one chosen with `withApiKey` or `for`.
 */
final readonly class AsaasClient
{
    /**
     * The zone Asaas reads and writes every date in. Dates on the wire carry
     * no zone, so responses are parsed in this one, and a relative date such
     * as "today" should be built in it before it is sent.
     */
    public const string TIMEZONE = 'America/Sao_Paulo';

    public function __construct(
        private Connection $connection,
        private AccountResolver $accounts,
    ) {}

    public function withApiKey(#[SensitiveParameter] string $apiKey, ?Environment $environment = null): self
    {
        return new self($this->connection->withApiKey($apiKey, $environment), $this->accounts);
    }

    /**
     * A named account, from `asaas.accounts` or wherever `AccountResolver` reads.
     *
     * @throws UnknownAccount
     */
    public function for(string $account): self
    {
        $found = $this->accounts->find($account);

        if (! $found instanceof Account) {
            throw UnknownAccount::named($account);
        }

        return $this->withApiKey($found->apiKey, $found->environment);
    }

    /**
     * The environment this client's key belongs to.
     */
    public function environment(): Environment
    {
        return $this->connection->environment;
    }

    public function customers(): Customers
    {
        return new Customers($this->connection);
    }

    public function payments(): Payments
    {
        return new Payments($this->connection);
    }

    public function subscriptions(): Subscriptions
    {
        return new Subscriptions($this->connection);
    }

    public function bills(): Bills
    {
        return new Bills($this->connection);
    }

    public function finance(): Finance
    {
        return new Finance($this->connection);
    }

    public function webhooks(): Webhooks
    {
        return new Webhooks($this->connection);
    }

    /**
     * The sandbox-only actions, for a client whose key is a sandbox one.
     *
     * @throws SandboxOnly for a production key
     */
    public function sandbox(): Sandbox
    {
        if ($this->connection->environment !== Environment::Sandbox) {
            throw SandboxOnly::inProduction();
        }

        return new Sandbox($this->connection);
    }
}
