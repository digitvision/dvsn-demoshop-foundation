<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Core\Framework\App;

use Dvsn\DemoshopFoundation\Core\Framework\DataAbstractionLayer\AbstractWriteProtectionExtension;
use Shopware\Core\Framework\App\AppDefinition;

/**
 * the apps of the shop: no app is added, switched off or pointed at another address
 */
class AppExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return AppDefinition::ENTITY_NAME;
    }
}
