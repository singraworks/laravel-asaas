<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

use Illuminate\Contracts\Config\Repository as Config;
use SingraWorks\LaravelAsaas\Account;
use SingraWorks\LaravelAsaas\AccountResolver;

/**
 * Which secret a delivery must carry, by the account label in its URL:
 * `/asaas/webhook` is the default account and uses `asaas.webhooks.token`;
 * `/asaas/webhook/acme` is the account `AccountResolver` knows as "acme", with its
 * own token or, lacking one, the shared one.
 */
final readonly class WebhookTokens
{
    public function __construct(
        private AccountResolver $accounts,
        private Config $config,
    ) {}

    /**
     * @return null|string null when the label names no account, or nothing is configured, so the delivery is refused
     */
    public function tokenFor(?string $account): ?string
    {
        if ($account === null) {
            return $this->shared();
        }

        $found = $this->accounts->find($account);

        if (! $found instanceof Account) {
            return null;
        }

        return $found->webhookToken ?? $this->shared();
    }

    private function shared(): ?string
    {
        $token = $this->config->get('asaas.webhooks.token');

        return is_string($token) && $token !== '' ? $token : null;
    }
}
