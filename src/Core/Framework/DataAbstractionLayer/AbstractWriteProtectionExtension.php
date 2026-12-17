<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Core\Framework\DataAbstractionLayer;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;
use Shopware\Core\Framework\DataAbstractionLayer\EntityProtection\EntityProtectionCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityProtection\WriteProtection;

/**
 * an entity that only the system context writes: the console, the seed scripts and the background work of shopware. a
 * visitor of the administration cannot write it on any way of the admin API, neither through its own routes nor through
 * sync, a nested write of another entity, an import or MCP. an entity that seed scripts write with the source of an
 * administrator lets the user scope write it as well; the data routes and sync stay shut for it.
 */
abstract class AbstractWriteProtectionExtension extends EntityExtension
{
    final public function extendProtections(EntityProtectionCollection $protections): void
    {
        $protections->add(new WriteProtection(...$this->allowedScopes()));
    }

    /**
     * the scopes that write the entity
     *
     * @return list<string>
     */
    protected function allowedScopes(): array
    {
        return [Context::SYSTEM_SCOPE];
    }
}
