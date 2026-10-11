<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Routing\UrlGenerator;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Data\CreateWebhook;
use SingraWorks\LaravelAsaas\Data\UpdateWebhook;
use SingraWorks\LaravelAsaas\Data\Webhook;
use SingraWorks\LaravelAsaas\Enums\EventType;

/**
 * Registers the package's endpoint as a webhook on Asaas, or brings the one
 * already registered for that URL up to date. Running it twice never makes
 * two webhooks.
 */
final class RegisterWebhook extends Command
{
    protected $signature = 'asaas:webhook
        {--url= : Where Asaas should post; the asaas.webhook route by default}
        {--name= : The webhook name on Asaas; the application name by default}
        {--email= : Where Asaas reports failed deliveries; asaas.webhooks.email by default}
        {--event=* : An event type to observe, repeatable; every PAYMENT_* type by default}';

    protected $description = "Register this application's webhook endpoint on Asaas";

    public function handle(AsaasClient $asaas, Config $config, UrlGenerator $url): int
    {
        $token = $config->get('asaas.webhooks.token');

        if (! is_string($token) || $token === '') {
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
        $endpoint = is_string($endpoint) && $endpoint !== '' ? $endpoint : $url->route('asaas.webhook');

        $name = $this->option('name');
        $appName = $config->get('app.name');
        $name = is_string($name) && $name !== '' ? $name : (is_string($appName) ? $appName : 'Laravel');

        $existing = $this->existing($asaas, $endpoint);

        $webhook = $existing instanceof Webhook
            ? $asaas->webhooks()->update($existing->id, new UpdateWebhook(
                name: $name,
                email: $email,
                events: $events,
                authToken: $token,
                enabled: true,
                interrupted: false,
            ))
            : $asaas->webhooks()->create(new CreateWebhook(
                name: $name,
                url: $endpoint,
                email: $email,
                events: $events,
                authToken: $token,
            ));

        $this->components->info(sprintf(
            'Webhook %s on Asaas %s.',
            $existing instanceof Webhook ? 'updated' : 'created',
            $asaas->environment()->value,
        ));
        $this->components->twoColumnDetail('Id', $webhook->id);
        $this->components->twoColumnDetail('URL', $webhook->url);
        $this->components->twoColumnDetail('Events', (string) count($webhook->events));
        $this->components->twoColumnDetail('Failures go to', $webhook->email);

        return self::SUCCESS;
    }

    /**
     * The types named with --event, or every PAYMENT_* type.
     *
     * @return null|list<EventType> null when a name is not an event type
     */
    private function events(): ?array
    {
        /** @var list<string> $names */
        $names = $this->option('event');

        if ($names === []) {
            return array_values(array_filter(
                EventType::cases(),
                static fn (EventType $type): bool => str_starts_with($type->value, 'PAYMENT_'),
            ));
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

    /**
     * The webhook Asaas already posts to this URL, if any.
     */
    private function existing(AsaasClient $asaas, string $endpoint): ?Webhook
    {
        foreach ($asaas->webhooks()->list(limit: 100)->items as $webhook) {
            if ($webhook->url === $endpoint) {
                return $webhook;
            }
        }

        return null;
    }
}
