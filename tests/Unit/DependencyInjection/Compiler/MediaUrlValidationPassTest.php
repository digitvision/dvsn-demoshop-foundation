<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\DependencyInjection\Compiler;

use Dvsn\DemoshopFoundation\DependencyInjection\Compiler\MediaUrlValidationPass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class MediaUrlValidationPassTest extends TestCase
{
    public function testTheDevelopmentConfigurationNoLongerSwitchesTheCheckOff(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('shopware.media.enable_url_validation', false);

        (new MediaUrlValidationPass())->process($container);

        static::assertTrue($container->getParameter('shopware.media.enable_url_validation'));
    }
}
