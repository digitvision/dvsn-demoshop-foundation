<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Struct\Order;

use Shopware\Core\Framework\Struct\Struct;

/**
 * a random order: how many different products (random from one to five if null), the quantity of each by position
 * (random from one to five where missing), the customer and the sales channel (the test customer and the storefront if
 * null)
 */
class OrderRequestStruct extends Struct
{
    /**
     * @param list<int> $quantities
     */
    public function __construct(
        protected ?int $productCount,
        protected array $quantities,
        protected ?string $customerId,
        protected ?string $salesChannelId,
    ) {
    }

    public function getProductCount(): ?int
    {
        return $this->productCount;
    }

    /**
     * @return list<int>
     */
    public function getQuantities(): array
    {
        return $this->quantities;
    }

    public function getCustomerId(): ?string
    {
        return $this->customerId;
    }

    public function getSalesChannelId(): ?string
    {
        return $this->salesChannelId;
    }
}
