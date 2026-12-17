<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * a demo shop runs in the development environment, and shopware's development configuration stops checking the address
 * of a media upload by URL: a visitor would make the server fetch addresses of its own network. the check is back on,
 * as in production; uploads from public addresses still work.
 */
class MediaUrlValidationPass implements CompilerPassInterface
{
    public const PARAMETER = 'shopware.media.enable_url_validation';

    public function process(ContainerBuilder $container): void
    {
        $container->setParameter(self::PARAMETER, true);
    }
}
