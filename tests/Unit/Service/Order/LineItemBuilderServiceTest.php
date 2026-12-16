<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Service\Order;

use Dvsn\DemoshopFoundation\Service\Order\LineItemBuilderService;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\Price\QuantityPriceCalculator;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\PriceCollection;
use Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

/**
 * the cart position of a random order: the unit price of the tier that holds the quantity
 */
class LineItemBuilderServiceTest extends TestCase
{
    public function testWithoutTiersThePriceOfTheProductCounts(): void
    {
        static::assertSame(10.0, $this->unitPrice($this->product([]), 3));
    }

    public function testTheFirstTierThatHoldsTheQuantityCounts(): void
    {
        $product = $this->product([[5, 9.0], [10, 8.0], [-1, 7.0]]);

        static::assertSame(9.0, $this->unitPrice($product, 1));
        static::assertSame(9.0, $this->unitPrice($product, 5));
        static::assertSame(8.0, $this->unitPrice($product, 6));
        static::assertSame(8.0, $this->unitPrice($product, 10));
    }

    public function testAQuantityAboveEveryTierTakesTheLastTier(): void
    {
        static::assertSame(7.0, $this->unitPrice($this->product([[5, 9.0], [10, 8.0], [-1, 7.0]]), 50));
    }

    public function testThePositionCarriesProductQuantityAndLabel(): void
    {
        $lineItem = $this->builder()->build($this->product([]), 4, $this->createStub(SalesChannelContext::class));

        static::assertSame(LineItem::PRODUCT_LINE_ITEM_TYPE, $lineItem->getType());
        static::assertSame('0123456789abcdef0123456789abcdef', $lineItem->getReferencedId());
        static::assertSame(4, $lineItem->getQuantity());
        static::assertSame('Prüfprodukt', $lineItem->getLabel());
        static::assertSame('DVSNUNIT1', $lineItem->getPayloadValue('productNumber'));
        static::assertTrue($lineItem->isGood());
    }

    private function unitPrice(SalesChannelProductEntity $product, int $quantity): float
    {
        $definition = $this->builder()->build($product, $quantity, $this->createStub(SalesChannelContext::class))->getPriceDefinition();
        static::assertInstanceOf(QuantityPriceDefinition::class, $definition);

        return $definition->getPrice();
    }

    private function builder(): LineItemBuilderService
    {
        $calculator = $this->createStub(QuantityPriceCalculator::class);
        $calculator->method('calculate')->willReturn($this->price(1.0, 1));

        return new LineItemBuilderService($calculator);
    }

    /**
     * a product of 10.00 with the tiers as quantity and unit price
     *
     * @param list<array{int, float}> $tiers
     */
    private function product(array $tiers): SalesChannelProductEntity
    {
        $product = new SalesChannelProductEntity();
        $product->setId('0123456789abcdef0123456789abcdef');
        $product->setProductNumber('DVSNUNIT1');
        $product->setTaxId('fedcba9876543210fedcba9876543210');
        $product->setStock(100);
        $product->setTranslated(['name' => 'Prüfprodukt']);
        $product->setCalculatedPrice($this->price(10.0, 1));
        $product->setCalculatedPrices(new PriceCollection(array_map(fn (array $tier): CalculatedPrice => $this->price($tier[1], $tier[0]), $tiers)));

        return $product;
    }

    private function price(float $unitPrice, int $quantity): CalculatedPrice
    {
        return new CalculatedPrice($unitPrice, $unitPrice, new CalculatedTaxCollection(), new TaxRuleCollection(), $quantity);
    }
}
