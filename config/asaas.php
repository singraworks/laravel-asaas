<?php

declare(strict_types=1);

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
    | Named accounts
    |--------------------------------------------------------------------------
    |
    | Extra keys reachable through Asaas::for('name'). Each entry takes the
    | same `api_key` and `environment` keys as the default account.
    |
    */

    'accounts' => [
        // 'tenant-a' => ['api_key' => env('ASAAS_TENANT_A_KEY')],
    ],

];
