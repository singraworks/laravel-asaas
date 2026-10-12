<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Routing\UrlGenerator;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Exceptions\UnknownAccount;
use SingraWorks\LaravelAsaas\Webhooks\WebhookRegistration;
use SingraWorks\LaravelAsaas\Webhooks\WebhookTokens;

/**
 * Registers the package's endpoint as a webhook on Asaas, for the default
 * account or one the `AccountResolver` knows by name, through
 * `Webhooks::register()`, so running it twice never makes two webhooks.
 */
final class RegisterWebhook extends Command
{
    protected $signature = 'asaas:webhook
        {--account= : An account name the AccountResolver knows; the default account otherwise}
        {--url= : Where Asaas should post; the asaas.webhook route by default}
        {--name= : The webhook name on Asaas; the application name by default}
        {--email= : Where Asaas reports failed deliveries; asaas.webhooks.email by default}
        {--event=* : An event type to observe, repeatable; every PAYMENT_*, SUBSCRIPTION_* and BILL_* type by default}';

    protected $description = "Register this application's webhook endpoint on Asaas";

    public function handle(AsaasClient $asaas, Config $config, UrlGenerator $url, WebhookTokens $tokens): int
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

        $token = $tokens->tokenFor($account);

        if ($token === null) {
            $this->components->error('Set ASAAS_WEBHOOK_TOKEN first: the endpoint only exists with a secret, and Asaas needs the same one.');

            return self::FAILURE;
        }

        $events = $this->events();

        if ($events === null) {
            return self::FAILURE;
        }

        $email = $this->email($config);

        if ($email === null) {
            $this->components->error('Give an email with --email or ASAAS_WEBHOOK_EMAIL; Asaas writes there when deliveries fail.');

            return self::FAILURE;
        }

        $endpoint = $this->option('url');
        $endpoint = is_string($endpoint) && $endpoint !== '' ? $endpoint : $url->route('asaas.webhook', ['account' => $account]);

        $name = $this->option('name');
        $appName = $config->get('app.name');
        $name = is_string($name) && $name !== '' ? $name : (is_string($appName) ? $appName : 'Laravel');

        $registration = $asaas->webhooks()->register(new WebhookRegistration(
            url: $endpoint,
            email: $email,
            authToken: $token,
            name: $name,
            events: $events,
        ));

        $this->components->info(sprintf(
            'Webhook %s on Asaas %s%s.',
            $registration->created ? 'created' : 'updated',
            $asaas->environment()->value,
            $account === null ? '' : sprintf(' for account "%s"', $account),
        ));
        $this->components->twoColumnDetail('Id', $registration->webhook->id);
        $this->components->twoColumnDetail('URL', $registration->webhook->url);
        $this->components->twoColumnDetail('Events', (string) count($registration->webhook->events));
        $this->components->twoColumnDetail('Failures go to', $registration->webhook->email);

        return self::SUCCESS;
    }

    /**
     * The types named with --event, or every PAYMENT_*, SUBSCRIPTION_* and BILL_* type.
     *
     * @return null|list<EventType> null when a name is not an event type
     */
    private function events(): ?array
    {
        /** @var list<string> $names */
        $names = $this->option('event');

        if ($names === []) {
            return EventType::defaults();
        }

        $events = [];

        foreach ($names as $name) {
            $type = EventType::tryFrom($name);

            if (! $type instanceof EventType) {
                $this->components->error(sprintf('"%s" is not an event type Asaas sends.', $name));

                return null;
            }

            $events[] = $type;
        }

        return $events;
    }

    private function email(Config $config): ?string
    {
        $email = $this->option('email');

        if (is_string($email) && $email !== '') {
            return $email;
        }

        $email = $config->get('asaas.webhooks.email');

        if (is_string($email) && $email !== '') {
            return $email;
        }

        if (! $this->input->isInteractive()) {
            return null;
        }

        $email = $this->ask('Which email should Asaas write to when deliveries fail?');

        return is_string($email) && $email !== '' ? $email : null;
    }
}
