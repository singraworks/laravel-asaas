<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Exceptions;

use Throwable;

/**
 * Every exception the package throws, so a caller can catch them all at once.
 */
interface AsaasException extends Throwable {}
