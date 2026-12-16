<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Order;

use Dvsn\DemoshopFoundation\Struct\Order\OrderRequestStruct;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;

interface OrderCreatorServiceInterface
{
    /**
     * an order of random products through the cart and the order route of the storefront; what fails stops the caller
     */
    public function create(OrderRequestStruct $request, Context $context): OrderEntity;
}
