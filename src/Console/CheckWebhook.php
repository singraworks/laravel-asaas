<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Routing\UrlGenerator;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Data\Webhook;
use SingraWorks\LaravelAsaas\Events\WebhookUnhealthy;
use SingraWorks\LaravelAsaas\Exceptions\UnknownAccount;
use SingraWorks\LaravelAsaas\Webhooks\WebhookIssue;

/**
 * Asks Asaas how the webhook posting to the endpoint is doing, for the
 * default account or a named one. A missing, disabled, interrupted,
 * penalized or tokenless webhook dispatches `WebhookUnhealthy` and fails
 * the command, so it can run on the scheduler. This sees what the endpoint
 * cannot: deliveries that never arrive.
 */
final class CheckWebhook extends Command
{
    protected $signature = 'asaas:webhook:check
        {--account= : A named account to check; the default account otherwise}
        {--url= : The URL Asaas should post to; the asaas.webhook route by default}';

    protected $description = 'Check that the webhook on Asaas can deliver to this application';

    public function handle(AsaasClient $asaas, UrlGenerator $url, Dispatcher $events): int
    {
        $account = $this->option('account');
        $account = is_string($account) && $account !== '' ? $account : null;

        if ($account !== null) {
            try {
                $asaas = $asaas->for($account);
            } catch (UnknownAccount $unknownAccount) {
                $this->components->error($unknownAccount->getMessage());

                return self::FAILURE;
            }
        }

        $endpoint = $this->option('url');
        $endpoint = is_string($endpoint) && $endpoint !== '' ? $endpoint : $url->route('asaas.webhook', ['account' => $account]);

        $webhook = $asaas->webhooks()->forUrl($endpoint);
        $issues = $webhook instanceof Webhook ? $webhook->issues() : [WebhookIssue::NotRegistered];

        $this->components->twoColumnDetail('URL', $endpoint);
        $this->components->twoColumnDetail('Environment', $asaas->environment()->value);

        if ($webhook instanceof Webhook) {
            $this->components->twoColumnDetail('Id', $webhook->id);
            $this->components->twoColumnDetail('Penalized deliveries', (string) $webhook->penalizedRequestsCount);
        }

        if ($issues === []) {
            $this->components->info('The webhook is enabled and delivering.');

            return self::SUCCESS;
        }

        foreach ($issues as $issue) {
            $this->components->error($issue->advice());
        }

        $events->dispatch(new WebhookUnhealthy($endpoint, $account, $webhook, $issues));

        return self::FAILURE;
    }
}
