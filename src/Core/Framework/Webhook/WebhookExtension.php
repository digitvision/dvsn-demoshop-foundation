<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Core\Framework\Webhook;

use Dvsn\DemoshopFoundation\Core\Framework\DataAbstractionLayer\AbstractWriteProtectionExtension;
use Shopware\Core\Framework\Webhook\WebhookDefinition;

/**
 * the webhooks, which send the data of the shop to any address
 */
class WebhookExtension extends AbstractWriteProtectionExtension
{
    public function getEntityName(): string
    {
        return WebhookDefinition::ENTITY_NAME;
    }
}
