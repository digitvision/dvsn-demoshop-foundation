<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Order;

use Dvsn\DemoshopFoundation\Service\Context\ContextBuilderServiceInterface;
use Dvsn\DemoshopFoundation\Service\Random\ProductFinderServiceInterface;
use Dvsn\DemoshopFoundation\Service\Random\RandomSelectorServiceInterface;
use Dvsn\DemoshopFoundation\Struct\Order\OrderRequestStruct;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\SalesChannel\AbstractCartOrderRoute;
use Shopware\Core\Checkout\Cart\SalesChannel\CartService;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;

class OrderCreatorService implements OrderCreatorServiceInterface
{
    /**
     * the most products and the highest quantity a random choice gives
     */
    private const RANDOM_MAXIMUM = 5;

    public function __construct(
        private readonly CartService $cartService,
        private readonly AbstractCartOrderRoute $cartOrderRoute,
        private readonly ContextBuilderServiceInterface $contextBuilderService,
        private readonly ProductFinderServiceInterface $productFinderService,
        private readonly LineItemBuilderServiceInterface $lineItemBuilderService,
        private readonly RandomSelectorServiceInterface $randomSelectorService,
    ) {
    }

    public function create(OrderRequestStruct $request, Context $context): OrderEntity
    {
        $salesChannelContext = $this->contextBuilderService->build($request->getCustomerId(), $request->getSalesChannelId(), $context);
        $products = $this->productFinderService->findRandom($request->getProductCount() ?? $this->randomQuantity(), $salesChannelContext);

        $lineItems = [];
        $position = 0;
        foreach ($products as $product) {
            $quantity = $request->getQuantities()[$position] ?? $this->randomQuantity();
            $lineItems[] = $this->lineItemBuilderService->build($product, $quantity, $salesChannelContext);
            ++$position;
        }

        $cart = $this->cartService->add(new Cart($salesChannelContext->getToken()), $lineItems, $salesChannelContext);
        $cart = $this->cartService->recalculate($cart, $salesChannelContext);

        return $this->cartOrderRoute->order($cart, $salesChannelContext, new RequestDataBag())->getOrder();
    }

    private function randomQuantity(): int
    {
        return $this->randomSelectorService->pickIndex(self::RANDOM_MAXIMUM) + 1;
    }
}
