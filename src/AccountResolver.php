<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas;

/**
 * Where the named accounts come from. `Asaas::for($name)`, the webhook
 * endpoint at `/asaas/webhook/{name}` and `asaas:webhook --account=name`
 * all look names up here. The default reads `asaas.accounts`; name your own
 * class in `asaas.account_resolver` to serve them from a database or
 * anywhere else.
 */
interface AccountResolver
{
    /**
     * @return null|Account null when no account goes by that name
     */
    public function find(string $name): ?Account;
}
