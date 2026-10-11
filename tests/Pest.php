<?php

declare(strict_types=1);

use SingraWorks\LaravelAsaas\Tests\E2E\E2ETestCase;
use SingraWorks\LaravelAsaas\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');
pest()->extend(E2ETestCase::class)->in('E2E');
