<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup;

use Shopware\Core\Framework\Plugin\Context\UninstallContext;

/**
 * runs on an uninstall. the plugin is the frame of a demo shop and has rebuilt the shop it is installed in, so the
 * uninstall is refused, with or without data; the processors and their tables stay as in every plugin.
 */
class Uninstall extends Helper\AbstractLifecycle
{
    public function uninstall(UninstallContext $context): void
    {
        throw new \RuntimeException('the demoshop foundation cannot be uninstalled, it has rebuilt this shop into a demo shop');
    }
}
