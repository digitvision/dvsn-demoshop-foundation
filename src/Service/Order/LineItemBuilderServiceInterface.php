<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Order;

use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

interface LineItemBuilderServiceInterface
{
    /**
     * the cart position of a product with the price of its tier for the quantity
     */
    public function build(SalesChannelProductEntity $product, int $quantity, SalesChannelContext $salesChannelContext): LineItem;
}
