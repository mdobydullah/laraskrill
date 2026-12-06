# LaraSkrill

[![Tests](https://github.com/mdobydullah/laraskrill/actions/workflows/tests.yml/badge.svg)](https://github.com/mdobydullah/laraskrill/actions/workflows/tests.yml)
[![Latest Stable Version](https://poser.pugx.org/obydul/laraskrill/v/stable)](https://packagist.org/packages/obydul/laraskrill)
[![Total Downloads](https://poser.pugx.org/obydul/laraskrill/downloads)](https://packagist.org/packages/obydul/laraskrill/stats)
[![Monthly Downloads](https://poser.pugx.org/obydul/laraskrill/d/monthly)](https://packagist.org/packages/obydul/laraskrill/stats)
[![Used by](https://img.shields.io/badge/used%20by-935%2B%20repos-blue)](https://github.com/mdobydullah/laraskrill/network/dependents)
[![License](https://poser.pugx.org/obydul/laraskrill/license)](LICENSE)

LaraSkrill lets you take payments and make refunds with [Skrill](https://www.skrill.com) in your Laravel app.

Your customer pays on Skrill's secure Quick Checkout page, so card details never touch your server. LaraSkrill creates the payment session, sends the customer to Skrill and helps you check the payment status that Skrill posts back to you.

- **Payments:** create a Skrill session and redirect the customer to checkout.
- **Refunds:** full and partial refunds through the Skrill API.
- **IPN check:** verify Skrill's `md5sig` and `sha2sig` signatures so fake "paid" posts are rejected.
- **Lightweight:** uses Laravel's HTTP client. No config file and no service provider to register.
- **Tested:** runs on Laravel 11, 12 and 13 with PHP 8.2 to 8.5 in CI.

## Requirements

| LaraSkrill | Laravel | PHP |
| --- | --- | --- |
| 1.3.x | 7.x to 13.x (tested on 11, 12 and 13) | 7.2.5 or higher (whatever your Laravel version needs) |

## Installation

```bash
composer require obydul/laraskrill
```

No service provider or config publishing is needed.

## Quick Look

```php
use Obydul\LaraSkrill\SkrillClient;
use Obydul\LaraSkrill\SkrillIpn;
use Obydul\LaraSkrill\SkrillRequest;

$skrillRequest = new SkrillRequest();
$skrillRequest->pay_to_email = config('services.skrill.merchant_email');
$skrillRequest->status_url = route('skrill.ipn');
$skrillRequest->amount = '10.26';
$skrillRequest->currency = 'USD';
$skrillRequest->prepare_only = 1;

$client = new SkrillClient($skrillRequest);
$sid = $client->generateSID();

return redirect()->away($client->paymentRedirectUrl($sid));

// in your status_url route
SkrillIpn::isValid($request->all(), config('services.skrill.secret_word')); // check the IPN signature
```

## Documentation

The docs and a working Laravel 13 demo app live in [laraskrill-integration](https://github.com/mdobydullah/laraskrill-integration).

1. [Installation and configuration](https://github.com/mdobydullah/laraskrill-integration/blob/main/docs/01-installation.md)
2. [Make a payment](https://github.com/mdobydullah/laraskrill-integration/blob/main/docs/02-payments.md)
3. [IPN (status_url)](https://github.com/mdobydullah/laraskrill-integration/blob/main/docs/03-ipn.md)
4. [Refunds](https://github.com/mdobydullah/laraskrill-integration/blob/main/docs/04-refunds.md)
5. [Testing with Skrill](https://github.com/mdobydullah/laraskrill-integration/blob/main/docs/05-testing.md) (test merchants, test cards and tunnels)

See the [CHANGELOG](CHANGELOG.md) for what changed in each version.

## Testing

```bash
composer install
composer test
```

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information. Parts of the code come from skrill-quick (BSD 3-Clause), see [NOTICE.md](NOTICE.md).

## Credits

The main idea of this package comes from [skrill-quick](https://github.com/mikicaivosevic/skrill-quick) by [Mikica Ivosevic](https://github.com/mikicaivosevic). Thank you!

For questions or problems, please open a topic in [Discussions](https://github.com/mdobydullah/laraskrill/discussions).
