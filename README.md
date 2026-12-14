# Deutsche Post Internetmarke Products REST API SDK

The Deutsche Post Internetmarke Products REST API SDK package offers an interface to the following web services:

- [Products API (Post & Parcel Germany) v1](https://developer.dhl.com/api-reference/products-api-post-parcel-germany)

## Requirements

### System Requirements

- PHP 8.3+ with JSON extension

### Package Requirements

- `netresearch/jsonmapper`: Mapper for deserialization of JSON response messages into PHP objects
- `php-http/client-common`: HTTPlug PluginClient for composable HTTP middleware
- `php-http/discovery`: Discovery service for HTTP client and message factory implementations
- `php-http/httplug`: Pluggable HTTP client abstraction
- `php-http/logger-plugin`: HTTP client logger plugin for HTTPlug
- `php-http/message`: HTTP message utilities, formatters and authentication
- `psr/http-client`: PSR-18 HTTP client interfaces
- `psr/http-factory`: PSR-17 HTTP message factory interfaces
- `psr/http-message`: PSR-7 HTTP message interfaces
- `psr/log`: PSR-3 logger interfaces

### Virtual Package Requirements

- `psr/http-client-implementation`: Any package that provides a PSR-18 compatible HTTP client
- `psr/http-factory-implementation`: Any package that provides PSR-17 compatible HTTP message factories
- `psr/http-message-implementation`: Any package that provides PSR-7 HTTP messages

### Development Package Requirements

- `fig/log-test`: PSR-3 logger implementation for testing purposes
- `nyholm/psr7`: PSR-7 HTTP message factory & message implementation
- `php-http/mock-client`: HTTPlug mock client implementation
- `phpunit/phpunit`: Testing framework
- `phpstan/phpstan`: Static analysis tool
- `rector/rector`: Automatic refactoring tool to help with PHP upgrades
- `squizlabs/php_codesniffer`: Static analysis tool

## Installation

```bash
$ composer require deutschepost/sdk-api-internetmarke-products
```

## Uninstallation

```bash
$ composer remove deutschepost/sdk-api-internetmarke-products
```

## Testing

```bash
$ ./vendor/bin/phpunit -c test/phpunit.xml
```

## Features

The Deutsche Post Internetmarke Products REST API SDK supports the following features:

* Retrieve current and future sales product versions

### Authentication

The Products API identifies the application by an API key obtained from the
[DHL API Developer Portal](https://developer.dhl.com/user/apps). The key is
sent in the `dhl-api-key` header and is redacted from all log output.

The key is passed to the SDK via the `ServiceFactory` constructor:

```php
$serviceFactory = new \DeutschePost\Sdk\InternetmarkeProducts\Service\ServiceFactory(
    apiKey: 'your-api-key',
);
```

Exception messages, string stack traces and exceptions passed to the logger do
not contain the API key. Stack frame arguments are outside the SDK's control: set
`zend.exception_ignore_args = On` (the `php.ini-production` default) so that
`Exception::getTrace()` does not hold the objects that carry them.

### Retrieve Product Versions

Retrieve all sales product versions that are currently valid or become valid
in the future for a given profile (default: `IM-PARTNER`). The same product ID
can occur several times, once per version, each with its own validity period.

Validity dates are returned in the `Europe/Berlin` time zone. The weight range
is `null` for products without weight limitation (e.g. postcards).

#### Public API

The library's components suitable for consumption comprise

* services:
  * service factory
  * product service
* data transfer objects:
  * sales product (ProdWS id, PPL id, name, version, destination, validity, PPL version range)
  * value (price with currency)
  * value range (length, width, height in mm; weight in g)
* exceptions:
  * `ServiceException`: any failure
  * `DetailedServiceException`: API error response with a message suitable for display
  * `AuthenticationException`: invalid API key

#### Usage

```php
$logger = new \Psr\Log\NullLogger();

$serviceFactory = new \DeutschePost\Sdk\InternetmarkeProducts\Service\ServiceFactory(
    apiKey: 'your-api-key',
    logger: $logger,
);

$productService = $serviceFactory->createProductService();

try {
    $products = $productService->getProductVersions('IM-PARTNER');

    foreach ($products as $product) {
        $pplId = $product->getPPLId();
        $price = $product->getPrice()->getAmount();
        $validFrom = $product->getValidFrom();
        $maxWeight = $product->getWeight()?->getMax();
    }
} catch (\DeutschePost\Sdk\InternetmarkeProducts\Exception\AuthenticationException $exception) {
    // invalid API key
} catch (\DeutschePost\Sdk\InternetmarkeProducts\Exception\ServiceException $exception) {
    // request failed
}
```
