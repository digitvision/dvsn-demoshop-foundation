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
use Shopware\Core\Framework\App\Aggregate\CmsBlock\AppCmsBlockDefinition;

/**
 * the shopping experience blocks of an app, which bring their own template
 */
class AppCmsBlockExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return AppCmsBlockDefinition::ENTITY_NAME;
    }
}
