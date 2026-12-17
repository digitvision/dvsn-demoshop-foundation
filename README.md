# Demoshop Foundation

The frame of the public demo shops of digitvision: a start page built by a seed script, legal pages, a test customer, an
administration closed for the public, and the services a seed script uses to fill the shop with examples.

**Only for a demo shop.** The installation rebuilds the shop (start page, mail delivery, domains, language of the
administration) and the plugin cannot be uninstalled.

## Features

- Start page of elements in German and English: notice boxes, free HTML, product lists
- Imprint and privacy policy, linked from the footer
- Installation: mail delivery off, English domain under `/en`, German administration, test customer `max@mustermann.de`
- Storefront: prefilled login of the test customer, demo notice in the checkout
- Administration: prefilled login; extensions can be neither uploaded nor removed; mailer, store, integrations, updates,
  usage data and first run wizard are closed, in the interface and at the admin API
- Services for seed scripts: `BaseService`, `OrderService`, `VariantService`

## Requirements

- Shopware 6.7
- PHP 8.2 to 8.4

## Installation

```bash
composer require dvsn/demoshop-foundation
bin/console plugin:install --activate DvsnDemoshopFoundation
```

## Usage in a seed script

```php
$baseService = $container->get('Dvsn\DemoshopFoundation\Service\BaseService');
$orderService = $container->get('Dvsn\DemoshopFoundation\Service\OrderService');

mt_srand(20241216);
$category = $baseService->createCategory('Beispiele', 'Examples');
$product = $baseService->createProduct('Beispiel', 'Example', 'DEMO1', 10.00 / 1.19, 10.00, $category);
$orderService->createRandomOrder(2, [1, 3], $baseService->createCustomer()->getId());
$baseService->createHomeElementAlert('Willkommen', 'Welcome', 1, 'success');
$baseService->createHomeElementProducts([$product->getId()], 2);
$baseService->regenerateSeoUrls();
```

Random picks follow `mt_srand()`, so a seed script with a fixed seed builds the same shop on every run. Every error
throws.

## Configuration

None.

## Development

`tests/run.sh [unit|phpstan|integration|e2e|all]` runs the tests in throwaway containers of the demo image;
`tests/run.sh shop` only builds the throwaway shop and leaves it running.

## Support

digitvision

## License

Proprietary
