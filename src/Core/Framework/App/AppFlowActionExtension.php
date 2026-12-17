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
use Shopware\Core\Framework\App\Aggregate\FlowAction\AppFlowActionDefinition;

/**
 * the flow actions of an app, which send data to an address of the app
 */
class AppFlowActionExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return AppFlowActionDefinition::ENTITY_NAME;
    }
}
