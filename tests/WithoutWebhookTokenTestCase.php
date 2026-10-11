<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests;

use Illuminate\Foundation\Application;

/**
 * The application as it boots with no webhook token configured.
 */
abstract class WithoutWebhookTokenTestCase extends TestCase
{
    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('asaas.webhooks.token');
    }
}
