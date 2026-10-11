<?php

declare(strict_types=1);
use SingraWorks\LaravelAsaas\ConfigAccountResolver;

return [

    /*
    |--------------------------------------------------------------------------
    | Default account
    |--------------------------------------------------------------------------
    |
    | The key the package uses when nothing else is said. Asaas keys carry the
    | environment in their prefix ("$aact_prod_" or "$aact_hmlg_"); leave
    | `environment` null to follow the prefix, or name it to be explicit.
    |
    */

    'api_key' => env('ASAAS_API_KEY'),

    'environment' => env('ASAAS_ENVIRONMENT'),

    /*
    |--------------------------------------------------------------------------
    | User agent
    |--------------------------------------------------------------------------
    |
    | Asaas requires a User-Agent header on accounts created after 2024-06-13.
    | Use "<application>/<version>", as the API docs suggest.
    |
    */

    'user_agent' => env('ASAAS_USER_AGENT', env('APP_NAME', 'Laravel').'/1.0'),

    /*
    |--------------------------------------------------------------------------
    | HTTP
    |--------------------------------------------------------------------------
    |
    | Seconds before a request gives up, and how a dropped connection is
    | retried. Failed responses are never retried here; the caller decides.
    |
    */

    'timeout' => 15,

    'retry' => [
        'times' => 2,
        'sleep' => 200,
    ],

    /*
    |--------------------------------------------------------------------------
    | Log channel
    |--------------------------------------------------------------------------
    |
    | A channel from config/logging.php that receives one debug line per
    | request: method, path, status and duration. A failed response, or a
    | successful one the package cannot read, also carries the raw body,
    | which holds customer data. Leave null to log nothing.
    |
    */

    'log_channel' => env('ASAAS_LOG_CHANNEL'),

    /*
    |--------------------------------------------------------------------------
    | Webhooks
    |--------------------------------------------------------------------------
    |
    | The endpoint Asaas posts events to. It exists only while `token` is
    | set: the same secret you register as the webhook's authToken on Asaas,
    | 32 to 255 characters. `email` is where Asaas writes when deliveries
    | fail; `php artisan asaas:webhook` registers the endpoint on Asaas with
    | these settings.
    |
    | Each accepted event is stored in `asaas_received_webhooks` (publish the
    | migration with the `asaas-migrations` tag), answered 200, and queued
    | as a job on `queue` that dispatches Events\WebhookReceived and records
    | whether the listeners ran. A redelivery of a stored event is ignored.
    | Processed rows older than `prune_after_days` go with `model:prune`;
    | null keeps them all.
    |
    */

    'webhooks' => [
        'token' => env('ASAAS_WEBHOOK_TOKEN'),
        'email' => env('ASAAS_WEBHOOK_EMAIL'),
        'path' => env('ASAAS_WEBHOOK_PATH', 'asaas/webhook'),
        'middleware' => ['api'],
        'queue' => [
            'connection' => env('ASAAS_WEBHOOK_QUEUE_CONNECTION'),
            'queue' => env('ASAAS_WEBHOOK_QUEUE'),
        ],
        'prune_after_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Named accounts
    |--------------------------------------------------------------------------
    |
    | Extra keys reachable through Asaas::for('name'), each with the same
    | `api_key` and `environment` keys as the default account, and an optional
    | `webhook_token` for deliveries to /asaas/webhook/name; without one they
    | carry the shared token above. Accounts kept elsewhere, in a database
    | say, come through your own AccountResolver named below instead; the
    | default one reads this list.
    |
    */

    'accounts' => [
        // 'tenant-a' => ['api_key' => env('ASAAS_TENANT_A_KEY'), 'webhook_token' => env('ASAAS_TENANT_A_WEBHOOK_TOKEN')],
    ],

    'account_resolver' => ConfigAccountResolver::class,

];
