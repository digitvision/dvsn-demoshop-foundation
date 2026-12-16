<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\SalesChannel;

use Shopware\Core\Framework\Context;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

interface SalesChannelCreatorServiceInterface
{
    /**
     * a german storefront at the given address beside the first one: same navigation, customer group and tax display,
     * every active payment and shipping method, and the products visible as in the first storefront
     */
    public function create(string $name, string $url, Context $context): SalesChannelEntity;
}
