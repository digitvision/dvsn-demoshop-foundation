<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service;

use Dvsn\DemoshopFoundation\Service\Order\OrderCreatorServiceInterface;
use Dvsn\DemoshopFoundation\Struct\Order\OrderRequestStruct;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;

/**
 * the service the seed scripts call for random orders; its signature is a contract with those scripts
 * (FixtureApiContractTest). the order is never null: what fails stops the seed script.
 */
class OrderService
{
    public function __construct(
        private readonly OrderCreatorServiceInterface $orderCreatorService,
    ) {
    }

    /**
     * @param list<int>|null $productsQuantity
     */
    public function createRandomOrder(
        ?int $productQuantity = null,
        ?array $productsQuantity = null,
        ?string $customerId = null,
        ?string $salesChannelId = null,
    ): ?OrderEntity {
        return $this->orderCreatorService->create(
            new OrderRequestStruct($productQuantity, $productsQuantity ?? [], $customerId, $salesChannelId),
            Context::createCLIContext(),
        );
    }
}
