<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Shopware\Core\Framework\Context;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

interface SalesChannelLookupServiceInterface
{
    /**
     * the oldest storefront of the shop with its domains, the one the demo shop is about
     */
    public function getStorefront(Context $context): SalesChannelEntity;

    /**
     * a sales channel with its domains, sorted by their address
     */
    public function getById(string $salesChannelId, Context $context): SalesChannelEntity;
}
