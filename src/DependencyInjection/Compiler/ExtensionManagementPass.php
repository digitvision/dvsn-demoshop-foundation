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
 * a demo shop gets its extensions when it is built, never at runtime: with shopware's deployment switch off, shopware
 * itself refuses to upload, download, install, uninstall, remove, activate, deactivate and update extensions through
 * the administration, and the administration hides these actions. the console and the seed scripts are not affected.
 */
class ExtensionManagementPass implements CompilerPassInterface
{
    public const PARAMETER = 'shopware.deployment.runtime_extension_management';

    public function process(ContainerBuilder $container): void
    {
        $container->setParameter(self::PARAMETER, false);
    }
}
