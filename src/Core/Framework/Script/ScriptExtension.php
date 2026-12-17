<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Core\Framework\Script;

use Dvsn\DemoshopFoundation\Core\Framework\DataAbstractionLayer\AbstractWriteProtectionExtension;
use Shopware\Core\Framework\Script\ScriptDefinition;

/**
 * the scripts of an app, which run in the hooks of the shop
 */
class ScriptExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return ScriptDefinition::ENTITY_NAME;
    }
}
