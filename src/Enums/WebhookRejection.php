<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Enums;

/**
 * Why the webhook endpoint refused a delivery. Each one tells a different
 * story: a URL that names no account, a caller that is not Asaas, a secret
 * that drifted from the one registered, or a body Asaas would not send.
 */
enum WebhookRejection: string
{
    /** The URL's account label has no webhook token: unknown to the resolver, or no secret anywhere. */
    case UnknownAccount = 'unknown_account';

    /** No asaas-access-token header; rarely Asaas. */
    case MissingToken = 'missing_token';

    /** A token that does not match the account's: the secret on Asaas and here have drifted apart. */
    case WrongToken = 'wrong_token';

    /** An authenticated body with no event id or name. */
    case Malformed = 'malformed';

    /**
     * The status the endpoint answers with.
     */
    public function status(): int
    {
        return $this === self::Malformed ? 400 : 401;
    }
}
