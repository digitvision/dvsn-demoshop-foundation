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
use Shopware\Core\Framework\App\Aggregate\AppScriptCondition\AppScriptConditionDefinition;

/**
 * the rule conditions of an app, which run a script
 */
class AppScriptConditionExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return AppScriptConditionDefinition::ENTITY_NAME;
    }
}
