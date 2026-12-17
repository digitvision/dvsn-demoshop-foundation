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
use Shopware\Core\Framework\App\Aggregate\AppPaymentMethod\AppPaymentMethodDefinition;

/**
 * the payment methods of an app, which the shop calls at addresses of the app
 */
class AppPaymentMethodExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return AppPaymentMethodDefinition::ENTITY_NAME;
    }
}
