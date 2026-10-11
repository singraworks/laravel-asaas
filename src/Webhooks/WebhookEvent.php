<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Webhooks;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use SingraWorks\LaravelAsaas\AsaasClient;
use SingraWorks\LaravelAsaas\Data\Bill;
use SingraWorks\LaravelAsaas\Data\Payment;
use SingraWorks\LaravelAsaas\Data\Subscription;
use SingraWorks\LaravelAsaas\Enums\EventType;
use SingraWorks\LaravelAsaas\Exceptions\InvalidWebhook;
use SingraWorks\LaravelAsaas\Exceptions\UnexpectedPayload;
use Throwable;

/**
 * One event Asaas delivered to the webhook endpoint. The envelope is read
 * on arrival; the resource object is kept raw in `payload` and mapped only
 * when asked for, so a payload the package cannot read never fails the
 * delivery itself.
 */
final readonly class WebhookEvent
{
    /**
     * @param string $event the event name as Asaas sent it
     * @param null|EventType $type the same name as the package knows it, or null for one it does not yet
     * @param null|string $account the account label from the endpoint's URL, null for the bare path
     * @param array<string, mixed> $payload the whole body, resource object included
     */
    private function __construct(
        public string $id,
        public string $event,
        public ?EventType $type,
        public ?DateTimeImmutable $dateCreated,
        public ?string $accountId,
        public ?string $ownerId,
        public ?string $account,
        public array $payload,
    ) {}

    /**
     * @param array<string, mixed> $payload
     * @param null|string $account the label the delivery was addressed to, see `AccountResolver`
     *
     * @throws InvalidWebhook when the body has no id or no event name
     */
    public static function fromPayload(array $payload, ?string $account = null): self
    {
        $id = $payload['id'] ?? null;
        $event = $payload['event'] ?? null;

        if (! is_string($id) || $id === '' || ! is_string($event) || $event === '') {
            throw InvalidWebhook::malformed();
        }

        $source = $payload['account'] ?? null;
        $source = is_array($source) ? $source : [];

        return new self(
            $id,
            $event,
            EventType::tryFrom($event),
            self::dateTime($payload['dateCreated'] ?? null),
            self::string($source['id'] ?? null),
            self::string($source['ownerId'] ?? null),
            $account,
            $payload,
        );
    }

    /**
     * The payment the event is about, for the PAYMENT_* events.
     *
     * @throws UnexpectedPayload
     */
    public function payment(): Payment
    {
        return $this->resource('payment', Payment::from(...));
    }

    /**
     * The subscription the event is about, for the SUBSCRIPTION_* events.
     *
     * @throws UnexpectedPayload
     */
    public function subscription(): Subscription
    {
        return $this->resource('subscription', Subscription::from(...));
    }

    /**
     * The bill payment the event is about, for the BILL_* events.
     *
     * @throws UnexpectedPayload
     */
    public function bill(): Bill
    {
        return $this->resource('bill', Bill::from(...));
    }

    private static function dateTime(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value)) {
            return null;
        }

        $dateTime = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, new DateTimeZone(AsaasClient::TIMEZONE));

        return $dateTime === false ? null : $dateTime;
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * @template T
     *
     * @param Closure(array<string, mixed>): T $map
     * @return T
     */
    private function resource(string $key, Closure $map): mixed
    {
        $resource = $this->payload[$key] ?? null;

        if (! is_array($resource)) {
            throw UnexpectedPayload::missing($key);
        }

        try {
            /** @var array<string, mixed> $resource */
            return $map($resource);
        } catch (Throwable $throwable) {
            throw UnexpectedPayload::unreadable($key, $throwable);
        }
    }
}
