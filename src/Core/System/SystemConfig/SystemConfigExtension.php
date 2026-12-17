<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Core\System\SystemConfig;

use Dvsn\DemoshopFoundation\Core\Framework\DataAbstractionLayer\AbstractWriteProtectionExtension;
use Shopware\Core\System\SystemConfig\SystemConfigDefinition;

/**
 * the settings as entity. the settings pages save through the system config service past this entity and stay usable;
 * the routes that save them refuse the keys a demo shop keeps (SettingLockService).
 */
class SystemConfigExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return SystemConfigDefinition::ENTITY_NAME;
    }
}
