<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\DependencyInjection\Compiler;

use Dvsn\DemoshopFoundation\DependencyInjection\Compiler\ExtensionManagementPass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class ExtensionManagementPassTest extends TestCase
{
    public function testShopwaresSwitchIsOffAfterTheConfiguration(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('shopware.deployment.runtime_extension_management', true);

        (new ExtensionManagementPass())->process($container);

        static::assertFalse($container->getParameter('shopware.deployment.runtime_extension_management'));
    }
}
