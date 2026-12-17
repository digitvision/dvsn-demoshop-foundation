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
use Shopware\Core\Framework\Context;
use Shopware\Core\System\Integration\IntegrationDefinition;

/**
 * the integrations, whose access keys reach the admin API. seed scripts write them with the source of an
 * administrator, so the user scope writes them as well; written there an integration gets neither the switch
 * "administrator", which only the system writes, nor a role (IntegrationRoleExtension), so it has no rights. the data
 * routes and sync stay shut.
 */
class IntegrationExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return IntegrationDefinition::ENTITY_NAME;
    }

    protected function allowedScopes(): array
    {
        return [Context::SYSTEM_SCOPE, Context::USER_SCOPE];
    }
}
