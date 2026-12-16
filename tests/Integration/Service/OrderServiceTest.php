<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Service;

use Dvsn\DemoshopFoundation\Tests\Integration\IntegrationTestCase;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * the random order of the seed scripts: through the cart and the order route of the storefront
 */
class OrderServiceTest extends IntegrationTestCase
{
    public function testCreateRandomOrderWithTheDefaultsOrdersForTheTestCustomer(): void
    {
        $order = $this->order($this->orderService()->createRandomOrder());
        $products = $order->getLineItems()?->filterByType(LineItem::PRODUCT_LINE_ITEM_TYPE);

        static::assertSame('max@mustermann.de', $order->getOrderCustomer()?->getEmail());
        static::assertSame($this->baseService()->getDefaultSalesChannel()->getId(), $order->getSalesChannelId());
        static::assertNotNull($products);
        static::assertGreaterThanOrEqual(1, $products->count());
        static::assertLessThanOrEqual(5, $products->count());
    }

    public function testCreateRandomOrderTakesCountQuantitiesAndCustomer(): void
    {
        $customer = $this->baseService()->createCustomer();

        $order = $this->order($this->orderService()->createRandomOrder(2, [3, 4], $customer->getId()));
        $quantities = array_values(array_map(
            static fn (\Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity $item): int => $item->getQuantity(),
            $order->getLineItems()?->filterByType(LineItem::PRODUCT_LINE_ITEM_TYPE)->getElements() ?? [],
        ));
        sort($quantities);

        static::assertSame($customer->getEmail(), $order->getOrderCustomer()?->getEmail());
        static::assertSame([3, 4], $quantities);
    }

    public function testCreateRandomOrderTakesTheSalesChannel(): void
    {
        $salesChannelId = $this->baseService()->getDefaultSalesChannel()->getId();

        $order = $this->order($this->orderService()->createRandomOrder(1, [2], null, $salesChannelId));

        static::assertSame($salesChannelId, $order->getSalesChannelId());
        static::assertSame(2, $order->getLineItems()?->filterByType(LineItem::PRODUCT_LINE_ITEM_TYPE)->first()?->getQuantity());
    }

    public function testThePositionsHaveTheGermanNamesOfTheProducts(): void
    {
        $order = $this->order($this->orderService()->createRandomOrder(3, [1, 1, 1]));
        $german = $this->baseService()->getLanguages()['de'];

        foreach ($order->getLineItems()?->filterByType(LineItem::PRODUCT_LINE_ITEM_TYPE) ?? [] as $item) {
            $name = $this->fetchOne(
                'SELECT COALESCE(t.name, pt.name) FROM product p
                 LEFT JOIN product_translation t ON t.product_id = p.id AND t.product_version_id = p.version_id AND t.language_id = UNHEX(?)
                 LEFT JOIN product_translation pt ON pt.product_id = p.parent_id AND pt.product_version_id = p.version_id AND pt.language_id = UNHEX(?)
                 WHERE p.id = UNHEX(?) AND p.version_id = UNHEX(?)',
                $german,
                $german,
                $item->getProductId(),
                \Shopware\Core\Defaults::LIVE_VERSION,
            );
            static::assertSame($name, $item->getLabel());
        }
    }

    public function testTheSameSeedOrdersTheSameProducts(): void
    {
        mt_srand(5);
        $first = $this->productNumbers($this->order($this->orderService()->createRandomOrder()));
        mt_srand(5);
        $second = $this->productNumbers($this->order($this->orderService()->createRandomOrder()));

        static::assertSame($first, $second);
    }

    public function testAnUnknownCustomerStopsTheSeedScript(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('the shop has no customer 0123456789abcdef0123456789abcdef');

        $this->orderService()->createRandomOrder(1, [1], '0123456789abcdef0123456789abcdef');
    }

    /**
     * @return list<string>
     */
    private function productNumbers(OrderEntity $order): array
    {
        $numbers = [];
        foreach ($order->getLineItems()?->filterByType(LineItem::PRODUCT_LINE_ITEM_TYPE) ?? [] as $item) {
            $numbers[] = (string) ($item->getPayload()['productNumber'] ?? '');
        }
        sort($numbers);

        return $numbers;
    }

    private function order(?OrderEntity $order): OrderEntity
    {
        static::assertNotNull($order);

        /** @var OrderEntity $loaded */
        $loaded = $this->repository('order')->search((new Criteria([$order->getId()]))->addAssociations(['lineItems', 'orderCustomer']), $this->context())->first();

        return $loaded;
    }
}
