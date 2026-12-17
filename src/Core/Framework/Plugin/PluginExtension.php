<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Core\Framework\Plugin;

use Dvsn\DemoshopFoundation\Core\Framework\DataAbstractionLayer\AbstractWriteProtectionExtension;
use Shopware\Core\Framework\Plugin\PluginDefinition;

/**
 * the plugins of the shop: none is switched off, the foundation least of all
 */
class PluginExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return PluginDefinition::ENTITY_NAME;
    }
}
