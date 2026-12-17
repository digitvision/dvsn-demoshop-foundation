<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

// shopware loads this file after its own routes; a route of the same name takes the place of shopware's
return static function (RoutingConfigurator $routes): void {
    $routes->import('../../Api/Controller/', 'attribute');
};
