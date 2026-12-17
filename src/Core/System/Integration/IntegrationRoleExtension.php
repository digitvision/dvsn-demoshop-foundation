<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Core\System\Integration;

use Dvsn\DemoshopFoundation\Core\Framework\DataAbstractionLayer\AbstractWriteProtectionExtension;
use Shopware\Core\System\Integration\Aggregate\IntegrationRole\IntegrationRoleDefinition;

/**
 * the roles of the integrations, which widen what an integration or an app may do
 */
class IntegrationRoleExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return IntegrationRoleDefinition::ENTITY_NAME;
    }
}
