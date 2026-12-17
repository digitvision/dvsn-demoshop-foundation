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
use Shopware\Core\Framework\App\Template\TemplateDefinition;

/**
 * the storefront templates of an app, which every visitor of the storefront gets
 */
class AppTemplateExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return TemplateDefinition::ENTITY_NAME;
    }
}
