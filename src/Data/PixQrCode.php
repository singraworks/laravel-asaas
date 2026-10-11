<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Data;

use DateTimeImmutable;
use SingraWorks\LaravelAsaas\AsaasClient;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

/**
 * The Pix code for a payment: `encodedImage` is the QR code as base64 PNG,
 * `payload` the "copia e cola" string.
 */
final class PixQrCode extends Data
{
    public function __construct(
        public string $encodedImage,
        public string $payload,
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d H:i:s', timeZone: AsaasClient::TIMEZONE)]
        public ?DateTimeImmutable $expirationDate = null,
        public ?string $description = null,
    ) {}
}
