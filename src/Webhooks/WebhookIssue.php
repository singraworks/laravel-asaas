<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

/**
 * Something on Asaas's side that keeps events from reaching the endpoint,
 * as `asaas:webhook:check` finds it. Events Asaas could not deliver wait in
 * its queue for up to 14 days, then are gone.
 */
enum WebhookIssue: string
{
    /** No webhook on the account posts to the endpoint's URL. */
    case NotRegistered = 'not_registered';

    /** The webhook is switched off; Asaas sends it nothing. */
    case Disabled = 'disabled';

    /** Asaas paused the queue after 15 failed deliveries in a row. */
    case Interrupted = 'interrupted';

    /** Deliveries failed and wait for retries at growing intervals. */
    case Penalized = 'penalized';

    /** The webhook carries no auth token, so the endpoint refuses all it sends. */
    case NoAuthToken = 'no_auth_token';

    /**
     * What it means, and what to do about it.
     */
    public function advice(): string
    {
        return match ($this) {
            self::NotRegistered => 'No webhook on Asaas posts to this URL. Run `php artisan asaas:webhook` to register it.',
            self::Disabled => 'The webhook is disabled, so Asaas sends it nothing. `php artisan asaas:webhook` enables it.',
            self::Interrupted => 'Asaas paused the queue after 15 failed deliveries in a row; events wait there for up to 14 days. Fix the cause, then `php artisan asaas:webhook` resumes it.',
            self::Penalized => 'Deliveries failed and Asaas is retrying them at growing intervals. Check the webhook logs on Asaas, and the rejections here.',
            self::NoAuthToken => 'The webhook has no auth token on Asaas, so this endpoint refuses every delivery. `php artisan asaas:webhook` sets it.',
        };
    }
}
