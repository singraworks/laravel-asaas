# laravel-asaas

[![CI](https://github.com/singraworks/laravel-asaas/actions/workflows/ci.yml/badge.svg)](https://github.com/singraworks/laravel-asaas/actions/workflows/ci.yml)
[![Downloads](https://img.shields.io/packagist/dt/singraworks/laravel-asaas)](https://packagist.org/packages/singraworks/laravel-asaas)

A typed Laravel SDK for the [Asaas](https://www.asaas.com) payments API. Requests and responses are value objects, not arrays, so PHPStan checks a call against the API before it runs.

> **Status:** scaffold only. The client design is under discussion, and the package exposes no API yet.

## Install

```bash
composer require singraworks/laravel-asaas
```

> Requires **PHP 8.4+** and **Laravel 12+**. The service provider is discovered automatically.

## Development

```bash
composer install
composer test           # the full gate: Rector and Pint dry runs, PHPStan, type coverage, code coverage
composer lint           # apply Rector and Pint fixes
composer analyse        # PHPStan only
composer test:mutate    # mutation testing
composer ci:check       # what CI runs
```

Thresholds are in [`composer.json`](composer.json). Coverage needs [pcov](https://github.com/krakjoe/pcov) or Xdebug. CI runs the gate for every pairing of PHP 8.4 or 8.5 with Laravel 12 or 13, each against both the lowest and the highest dependency sets.

## License

MIT. See [LICENSE](LICENSE). Maintained by [Singra](https://singraworks.com).
