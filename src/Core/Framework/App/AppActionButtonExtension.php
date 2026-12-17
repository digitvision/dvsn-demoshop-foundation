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
use Shopware\Core\Framework\App\Aggregate\ActionButton\ActionButtonDefinition;

/**
 * the action buttons of an app, which call an address of the app
 */
class AppActionButtonExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return ActionButtonDefinition::ENTITY_NAME;
    }
}
