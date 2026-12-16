<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

// loads the composer autoloader of the shopware around the plugin, so framework classes the units touch resolve, then
// registers the plugin's own namespaces
$loader = require __DIR__ . '/../../../../vendor/autoload.php';
$loader->addPsr4('Dvsn\\DemoshopFoundation\\', __DIR__ . '/../src/');
$loader->addPsr4('Dvsn\\DemoshopFoundation\\Tests\\', __DIR__ . '/');
