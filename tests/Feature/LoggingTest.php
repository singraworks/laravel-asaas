<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;
use SingraWorks\BrFields\Documents\Cpf;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Connection;
use SingraWorks\LaravelAsaas\Data\CreateCustomer;
use SingraWorks\LaravelAsaas\Exceptions\AsaasException;
use SingraWorks\LaravelAsaas\Exceptions\NotFound;
use SingraWorks\LaravelAsaas\Exceptions\UnexpectedResponse;
use SingraWorks\LaravelAsaas\Facades\Asaas;
use SingraWorks\LaravelAsaas\Tests\TestCase;

mutates(Connection::class, UnexpectedResponse::class);

/**
 * @return list<LogRecord>
 */
function asaasLog(): array
{
    $logger = Log::channel('asaas')->getLogger();
    assert($logger instanceof Logger);

    $handler = $logger->getHandlers()[0];
    assert($handler instanceof TestHandler);

    return $handler->getRecords();
}

beforeEach(function (): void {
    config()->set('logging.channels.asaas', ['driver' => 'monolog', 'handler' => TestHandler::class]);
    config()->set('asaas.log_channel', 'asaas');

    app()->forgetInstance(AsaasClient::class);
});

it('logs one debug line per successful request, without the body', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response(TestCase::fixture('customer'))]);

    Asaas::customers()->find('cus_1');

    $records = asaasLog();

    expect($records)->toHaveCount(1)
        ->and($records[0]->level)->toBe(Level::Debug)
        ->and($records[0]->message)->toBe('Asaas GET customers/cus_1 200')
        ->and($records[0]->context)->toHaveKeys(['method', 'path', 'status', 'duration_ms'])
        ->and($records[0]->context)->not->toHaveKey('body')
        ->and($records[0]->context['method'])->toBe('GET')
        ->and($records[0]->context['path'])->toBe('customers/cus_1')
        ->and($records[0]->context['status'])->toBe(200)
        ->and($records[0]->context['duration_ms'])->toBeInt()->toBeGreaterThanOrEqual(0);
});

it('logs the raw body of a failed response before throwing', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response('{"errors":[{"code":"invalid_object","description":"not found"}]}', 404)]);

    expect(fn () => Asaas::customers()->find('cus_1'))->toThrow(NotFound::class);

    $records = asaasLog();

    expect($records)->toHaveCount(1)
        ->and($records[0]->level)->toBe(Level::Debug)
        ->and($records[0]->message)->toBe('Asaas GET customers/cus_1 404')
        ->and($records[0]->context['status'])->toBe(404)
        ->and($records[0]->context['body'])->toBe('{"errors":[{"code":"invalid_object","description":"not found"}]}');
});

it('turns a successful body it cannot map into UnexpectedResponse and logs it', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers' => Http::response(['object' => 'customer'], 200)]);

    try {
        Asaas::customers()->create(new CreateCustomer(name: 'Ana', cpfCnpj: Cpf::from('24971563792')));
    } catch (UnexpectedResponse $unexpectedResponse) {
        expect($unexpectedResponse)->toBeInstanceOf(AsaasException::class)
            ->and($unexpectedResponse->getMessage())->toStartWith('Asaas answered with a body the package cannot read: ')
            ->and($unexpectedResponse->getCode())->toBe(200)
            ->and($unexpectedResponse->response->json())->toBe(['object' => 'customer'])
            ->and($unexpectedResponse->getPrevious())->toBeInstanceOf(Throwable::class);

        $records = asaasLog();

        expect($records)->toHaveCount(1)
            ->and($records[0]->message)->toBe('Asaas POST customers 200')
            ->and($records[0]->context['body'])->toBe('{"object":"customer"}');

        return;
    }

    $this->fail('UnexpectedResponse was not thrown.');
});

it('treats a successful response that is not a JSON object as unreadable', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response('<html>maintenance</html>', 200)]);

    expect(fn () => Asaas::customers()->find('cus_1'))
        ->toThrow(UnexpectedResponse::class, 'The body is not a JSON object.');

    expect(asaasLog()[0]->context['body'])->toBe('<html>maintenance</html>');
});

it('logs a delete, whose body is never read', function (): void {
    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response('', 200)]);

    Asaas::customers()->delete('cus_1');

    $records = asaasLog();

    expect($records)->toHaveCount(1)
        ->and($records[0]->message)->toBe('Asaas DELETE customers/cus_1 200')
        ->and($records[0]->context)->not->toHaveKey('body');
});

it('keeps the logger when switching to another key', function (): void {
    Http::fake([TestCase::PRODUCTION.'/customers/cus_1' => Http::response(TestCase::fixture('customer'))]);

    Asaas::for('tenant-a')->customers()->find('cus_1');

    expect(asaasLog())->toHaveCount(1);
});

it('logs nothing when no channel is configured', function (): void {
    config()->set('asaas.log_channel');
    app()->forgetInstance(AsaasClient::class);

    Http::fake([TestCase::SANDBOX.'/customers/cus_1' => Http::response(TestCase::fixture('customer'))]);

    Asaas::customers()->find('cus_1');

    expect(asaasLog())->toBe([]);
});
