<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\Data\Page;
use SingraWorks\LaravelAsaas\Exceptions\ApiError;
use SingraWorks\LaravelAsaas\Exceptions\AsaasException;
use Spatie\LaravelData\Data;

arch()->preset()->php();
arch()->preset()->security();

arch('source files declare strict types')
    ->expect('SingraWorks\LaravelAsaas')
    ->toUseStrictTypes();

arch('every exception is catchable as AsaasException')
    ->expect('SingraWorks\LaravelAsaas\Exceptions')
    ->classes()
    ->toImplement(AsaasException::class)
    ->ignoring(ApiError::class);

arch('request and response objects are laravel-data objects')
    ->expect('SingraWorks\LaravelAsaas\Data')
    ->classes()
    ->toExtend(Data::class)
    ->ignoring(Page::class);

arch('resources never touch the HTTP client directly')
    ->expect('SingraWorks\LaravelAsaas\Resources')
    ->not->toUse([Http::class, Factory::class]);
