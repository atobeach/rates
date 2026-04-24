<h1 align="center">Rates</h1>

<p align="center">
Retrieve exchange rates for a base currency using various services (online & local).
</p>

<p align="center">
<a href="https://github.com/atobeach/rates/actions"><img src="https://img.shields.io/github/actions/workflow/status/atobeach/rates/run-tests.yml?branch=master&style=flat-square" alt="Build status"></a>
<a href="https://packagist.org/packages/atobeach/rates"><img src="https://img.shields.io/packagist/dt/atobeach/rates.svg?style=flat-square" alt="Number of downloads"></a>
<a href="https://packagist.org/packages/atobeach/rates"><img src="https://img.shields.io/packagist/l/atobeach/rates.svg?style=flat-square" alt="MIT license"></a>
</p>

## Index

- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Testing](#testing)
- [Drivers](#drivers)
- [Versioning](#versioning)

## Requirements

- PHP >= 8.1
- Laravel >= 8.0

## Installation

Install rates using `composer require`:

```bash
composer require atobeach/rates
```

Publish the configuration file (this will create a `rates.php` file inside the `config` directory):

```bash
php artisan vendor:publish --provider="AtoBeach\Rates\RatesServiceProvider"
```

## Usage

### Retrieve rates for the default base currency

```php
use AtoBeach\Rates\Facades\Rates;

if ($rate = Rates::get()) {
    // Successfully retrieved rates.
    echo $rate->rates['EUR'];
} else {
    // Failed retrieving rates.
}
```

> **Important**:
> - This method retrieves the configured default base currency via `config('rates.base')`.
> - In the default configuration, `testing.enabled` is active, the returned base currency is `USD`. Disable it to use the configured default base.

### Retrieve rates for a specific base currency

```php
$rate = Rates::get('EUR');
```

## Testing

You may call `Rates::fake` with an array of base currency patterns and their expected rates to fake the rates of a base currency:

```php
use AtoBeach\Rates\Rate;
use AtoBeach\Rates\Facades\Rates;

Rates::fake([
    'USD' => Rate::make([
        'rates' => ['EUR' => 0.92, 'GBP' => 0.78],
        'source' => 'European Central Bank',
        // ...
    ])
]);

// Somewhere in your application...

$rate = Rates::get('USD'); // Rate
```

If you prefer, you may use an asterisk to return the same rates for any base currency that is given:

```php
Rates::fake([
    '*' => Rate::make([
        'rates' => ['EUR' => 0.92, 'GBP' => 0.78],
        // ...
    ])
]);

$rate = Rates::get($anyBase); // Rate
```

If no expectations are given, or an expectation is not matched, `Rates::get` will return `false`:

```php
Rates::fake();

Rates::get($anyBase); // false
```

If your application attempts to retrieve rates for multiple base currencies, you may provide multiple base currency expectation patterns:

```php
Rates::fake([
    'USD' => Rate::make([
        'rates' => ['EUR' => 0.92, 'GBP' => 0.78],
        // ...
    ]),
    'EUR' => Rate::make([
        'rates' => ['USD' => 1.09, 'GBP' => 0.85],
        // ...
    ]),
]);
```

You may also use an asterisk to fake several base currency patterns:

```php
Rates::fake([
    'US*' => Rate::make([
        'rates' => ['EUR' => 0.92],
        // ...
    ]),
    'EU*' => Rate::make([
        'rates' => ['USD' => 1.09],
        // ...
    ]),
]);
```

## Drivers

### Available Drivers

Available drivers:

- [Frankfurter](https://www.frankfurter.app) - Default
- [ExchangeRate-API](https://www.exchangerate-api.com)
- [Open Exchange Rates](https://openexchangerates.org)
- [Fixer](https://fixer.io)
- [CurrencyLayer](https://currencylayer.com)
- [exchangerate.host](https://exchangerate.host)
- [Apilayer Currency Data](https://apilayer.com/marketplace/currency_data-api)
- [Fawaz Ahmed Currency API](https://github.com/fawazahmed0/exchange-api)
- [European Central Bank](https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/html/index.en.html)
- [Config](#config-driver)

#### Setting up the European Central Bank driver (optional)

It is encouraged to set up the European Central Bank driver as a fallback driver using a local
reference file so that some rate information is returned in the event of hitting a rate
limit or outage from the external web services.

To set up the European Central Bank driver to retrieve rates from your own server, you must:

1. Run `php artisan rates:update` to download the latest `eurofxref-daily.xml` file into your `database/ecb` directory
2. That's it, you're all set!

> **Note**: Keep in mind, you'll need to update this file by running `rates:update`
> on a regular basis to retrieve the most current rates.

### Fallback Drivers

In the config file, you can specify as many fallback drivers as you wish. It is
recommended to configure the European Central Bank driver with the local reference
file (mentioned above), so you are always retrieving some generic rate
information.

If an exception occurs trying to grab a driver (such as a 400/500 error if the
providers API changes), it will automatically use the next driver in line.

### Config Driver

The `Config` driver reads rates from your `config/rates.php` file directly, without
performing any HTTP requests. This is useful as a deterministic fallback, or
when you prefer to manage a small set of known rates yourself:

```php
// config/rates.php

'config' => [
    'source' => 'Static Configuration',
    'date' => '2024-01-01',
    'bases' => [
        'USD' => [
            'EUR' => 0.92,
            'GBP' => 0.78,
        ],
    ],
],
```

### Creating your own drivers

To create your own driver, simply create a class in your application, and extend the abstract Driver:

```php
namespace App\Rates\Drivers;

use Illuminate\Support\Fluent;
use Illuminate\Support\Facades\Http;
use AtoBeach\Rates\Rate;
use AtoBeach\Rates\Request;
use AtoBeach\Rates\Drivers\Driver;

class MyDriver extends Driver
{
    protected function process(Request $request): Fluent
    {
         $response = Http::get("https://driver-url.com", ['base' => $request->getBase()]);

         return new Fluent($response->json());
    }

    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->rates = (array) $data->rates;

        return $rate;
    }
}
```

Then, insert your driver class name into the configuration file:

```php
// config/rates.php

'driver' => App\Rates\Drivers\MyDriver::class,
```

If you're fetching rates using an HTTP service, it may be useful to extend the `HttpDriver`
to reduce the code you need to write:

```php
namespace App\Rates\Drivers;

use Illuminate\Support\Fluent;
use AtoBeach\Rates\Rate;
use AtoBeach\Rates\Drivers\HttpDriver;

class MyDriver extends HttpDriver
{
    public function url(string $base): string
    {
        return "http://driver-url.com?base=$base";
    }

    protected function hydrate(Rate $rate, Fluent $data): Rate
    {
        $rate->rates = (array) $data->rates;

        return $rate;
    }
}
```

## Versioning

Rates is versioned under the Semantic Versioning guidelines as much as possible.

Releases will be numbered with the following format:

```
<major>.<minor>.<patch>
```

And constructed with the following guidelines:

- Breaking backward compatibility bumps the major and resets the minor and patch.
- New additions without breaking backward compatibility bumps the minor and resets the patch.
- Bug fixes and misc changes bumps the patch.

Minor versions are not maintained individually, and you're encouraged to upgrade through to the next minor version.

Major versions are maintained individually through separate branches.
