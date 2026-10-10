<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use SingraWorks\LaravelAsaas\Exceptions\ApiError;
use SingraWorks\LaravelAsaas\Exceptions\AsaasException;
use SingraWorks\LaravelAsaas\Exceptions\Forbidden;
use SingraWorks\LaravelAsaas\Exceptions\NotFound;
use SingraWorks\LaravelAsaas\Exceptions\RateLimited;
use SingraWorks\LaravelAsaas\Exceptions\RequestFailed;
use SingraWorks\LaravelAsaas\Exceptions\ServerError;
use SingraWorks\LaravelAsaas\Exceptions\Unauthenticated;
use SingraWorks\LaravelAsaas\Exceptions\UnexpectedResponse;
use SingraWorks\LaravelAsaas\Exceptions\ValidationFailed;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(RequestFailed::class, ValidationFailed::class, RateLimited::class, ApiError::class);

it('turns a 400 into ValidationFailed carrying every error', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response([
        'errors' => [
            ['code' => 'invalid_value', 'description' => 'The value field must be informed'],
            ['code' => 'invalid_dueDate', 'description' => 'The due date cannot be earlier than today'],
            'not an error object',
        ],
    ], 400)]);

    try {
        Asaas::customers()->find('cus_1');
    } catch (ValidationFailed $validationFailed) {
        expect($validationFailed)->toBeInstanceOf(AsaasException::class)
            ->and($validationFailed->getMessage())->toBe('The value field must be informed The due date cannot be earlier than today')
            ->and($validationFailed->getCode())->toBe(400)
            ->and($validationFailed->response->status())->toBe(400)
            ->and($validationFailed->errors())->toEqual([
                new ApiError('invalid_value', 'The value field must be informed'),
                new ApiError('invalid_dueDate', 'The due date cannot be earlier than today'),
            ]);

        return;
    }

    $this->fail('ValidationFailed was not thrown.');
});

it('keeps a generic message for a 400 whose errors are unusable', function (mixed $body): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response($body, 400)]);

    expect(fn () => Asaas::customers()->find('cus_1'))
        ->toThrow(ValidationFailed::class, 'Asaas rejected the request as invalid.');
})->with([
    'empty body' => [''],
    'errors is not a list' => [['errors' => 'boom']],
    'entry without a code' => [['errors' => [['description' => 'x']]]],
    'entry with a non-string code' => [['errors' => [['code' => 1, 'description' => 'x']]]],
    'entry without a description' => [['errors' => [['code' => 'x']]]],
]);

it('maps each documented status to its own exception', function (int $status, string $exception, string $message): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response('', $status)]);

    expect(fn () => Asaas::customers()->find('cus_1'))->toThrow($exception, $message);
})->with([
    [401, Unauthenticated::class, 'Asaas rejected the API key.'],
    [403, Forbidden::class, 'Asaas refused the request.'],
    [404, NotFound::class, 'Asaas has no such endpoint or object.'],
    [429, RateLimited::class, 'Asaas rate limit reached.'],
    [500, ServerError::class, 'Asaas failed to process the request.'],
    [503, ServerError::class, 'Asaas failed to process the request.'],
    [418, UnexpectedResponse::class, 'Asaas answered with status 418.'],
]);

it('reads the seconds until a rate limit resets', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response('', 429, ['RateLimit-Reset' => '37'])]);

    try {
        Asaas::customers()->find('cus_1');
    } catch (RateLimited $rateLimited) {
        expect($rateLimited->retryAfter())->toBe(37);

        return;
    }

    $this->fail('RateLimited was not thrown.');
});

it('has no reset time when Asaas sends none', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response('', 429)]);

    try {
        Asaas::customers()->find('cus_1');
    } catch (RateLimited $rateLimited) {
        expect($rateLimited->retryAfter())->toBeNull();

        return;
    }

    $this->fail('RateLimited was not thrown.');
});
