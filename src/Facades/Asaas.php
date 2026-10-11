<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Facades;

use Illuminate\Support\Facades\Facade;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Environment;
use SingraWorks\LaravelAsaas\Resources\Customers;
use SingraWorks\LaravelAsaas\Resources\Payments;
use SingraWorks\LaravelAsaas\Resources\Subscriptions;
use SingraWorks\LaravelAsaas\Resources\Webhooks;

/**
 * @method static AsaasClient withApiKey(string $apiKey, ?Environment $environment = null)
 * @method static AsaasClient for(string $account)
 * @method static Customers customers()
 * @method static Payments payments()
 * @method static Subscriptions subscriptions()
 * @method static Webhooks webhooks()
 *
 * @see AsaasClient
 */
final class Asaas extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AsaasClient::class;
    }
}
