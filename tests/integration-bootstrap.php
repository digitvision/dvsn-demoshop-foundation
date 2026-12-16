<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

// boots the kernel that the seed scripts of the demo image boot, inside the shop the tests run in, with the plugin
// installed there. the tests reach the plugin the way a seed script does: through the container of this kernel.
$kernel = require '/opt/shopware/boot.php';
$loader = require '/var/www/html/vendor/autoload.php';
$loader->addPsr4('Dvsn\\DemoshopFoundation\\Tests\\', __DIR__ . '/');

Dvsn\DemoshopFoundation\Tests\Integration\IntegrationTestCase::useKernel($kernel);
