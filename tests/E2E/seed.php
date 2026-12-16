<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

// a small seed script like the ones of the demo shops: it boots the kernel of the demo image, fetches the three
// services by their ids and builds a start page, a category with products, customers and orders. the integration and
// e2e tests read what it builds. every fault stops it.

use Doctrine\DBAL\Connection;

$kernel = require '/opt/shopware/boot.php';
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if ((error_reporting() & $severity) === 0 || \in_array($severity, [\E_DEPRECATED, \E_USER_DEPRECATED], true)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});
mt_srand(20241216);
$container = $kernel->getContainer();

/** @var Connection $connection */
$connection = $container->get(Connection::class);

// the administration opens on the dashboard without the windows about usage data and the new look
$connection->executeStatement("
    INSERT INTO `consent_state` (`id`, `name`, `identifier`, `state`, `actor`, `revision`, `updated_at`)
    SELECT UNHEX(MD5(CONCAT('dvsn-demo-consent:', 'backend_data'))), 'backend_data', 'system', 'declined', `username`, NULL, NOW(3)
    FROM `user` WHERE `admin` = 1 ORDER BY `created_at` LIMIT 1
");
$connection->executeStatement("
    INSERT INTO `user_config` (`id`, `user_id`, `key`, `value`, `created_at`)
    SELECT UNHEX(MD5(CONCAT('dvsn-demo-ui-shell:', LOWER(HEX(`id`))))), `id`, 'core.uiShellUpdate2026ModalSeen', '{\"seen\": true}', NOW(3)
    FROM `user`
");

/** @var Dvsn\DemoshopFoundation\Service\BaseService $baseService */
$baseService = $container->get('Dvsn\DemoshopFoundation\Service\BaseService');

/** @var Dvsn\DemoshopFoundation\Service\OrderService $orderService */
$orderService = $container->get('Dvsn\DemoshopFoundation\Service\OrderService');

/** @var Dvsn\DemoshopFoundation\Service\VariantService $variantService */
$variantService = $container->get('Dvsn\DemoshopFoundation\Service\VariantService');

$variantService->updateTshirt();

$category = $baseService->createCategory('Prüfung', 'Test');
$productA = $baseService->createProduct('Prüfprodukt A', 'Test product A', 'DVSNTEST1', 10.00 / 1.19, 10.00, $category);
$productB = $baseService->createProduct('Prüfprodukt B', 'Test product B', 'DVSNTEST2', 24.95 / 1.19, 24.95, $category);
$productC = $baseService->createProduct('Prüfprodukt C', 'Test product C', 'DVSNTEST3', 99.00 / 1.19, 99.00, $category);

$customerA = $baseService->createCustomer();
$customerB = $baseService->createCustomer();
$orderService->createRandomOrder(2, [1, 2], $customerA->getId()) ?? throw new RuntimeException('order of customer A not created');
$orderService->createRandomOrder(3, [], $customerB->getId()) ?? throw new RuntimeException('order of customer B not created');

$baseService->createHomeElementContent(
    '<h1>Willkommen</h1><p>Willkommen im Prüfshop der Demoshop Foundation.</p>',
    '<h1>Welcome</h1><p>Welcome to the test shop of the demoshop foundation.</p>',
    1
);
$baseService->createHomeElementAlert('Dieser Demoshop dient der Präsentation unserer Erweiterung<br><strong>Prüfung</strong>', 'This demo shop presents our extension<br><strong>Test</strong>', 2, 'success');
$baseService->createHomeElementAlert('Ein Hinweis mit <strong>Info</strong>', 'A notice with <strong>info</strong>', 3);
$baseService->createHomeElementAlert('Eine Grenze der Demo', 'A limit of the demo', 4, 'warning');
$baseService->createHomeElementProducts([$productA->getId(), $productB->getId(), $productC->getId()], 5);
$baseService->createHomeElementContent('<img class="dvsn-test-counter" src="/counter?k=--timestamp--" alt="" />', '<img class="dvsn-test-counter" src="/counter?k=--timestamp--" alt="" />', 6);

$baseService->regenerateSeoUrls();

echo "seed done\n";
