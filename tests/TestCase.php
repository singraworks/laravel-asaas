<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;
use SingraWorks\LaravelAsaas\AsaasServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param Application $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [AsaasServiceProvider::class];
    }
}
