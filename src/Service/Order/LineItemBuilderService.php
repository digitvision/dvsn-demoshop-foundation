<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Order;

use Shopware\Core\Checkout\Cart\Delivery\Struct\DeliveryInformation;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\LineItem\QuantityInformation;
use Shopware\Core\Checkout\Cart\Price\QuantityPriceCalculator;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\QuantityPriceDefinition;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Defaults;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class LineItemBuilderService implements LineItemBuilderServiceInterface
{
    public function __construct(
        private readonly QuantityPriceCalculator $quantityPriceCalculator,
    ) {
    }

    public function build(SalesChannelProductEntity $product, int $quantity, SalesChannelContext $salesChannelContext): LineItem
    {
        $lineItem = new LineItem($product->getId(), LineItem::PRODUCT_LINE_ITEM_TYPE, $product->getId(), $quantity);

        $lineItem
            ->setLabel((string) $product->getTranslation('name'))
            ->setGood(true)
            ->setStackable(true)
            ->setRemovable(true)
            ->setDescription(null)
            ->setQuantityInformation(new QuantityInformation())
            ->setDeliveryInformation(new DeliveryInformation(
                $product->getStock(),
                $product->getWeight(),
                $product->getShippingFree() === true,
                $product->getRestockTime(),
                null,
                $product->getHeight(),
                $product->getWidth(),
                $product->getLength(),
            ))
            ->setCover($product->getCover()?->getMedia())
            ->setPayload([
                'isCloseout' => $product->getIsCloseout(),
                'customFields' => $product->getCustomFields(),
                'purchasePrices' => $product->getPurchasePrices() !== null ? json_encode($product->getPurchasePrices(), \JSON_THROW_ON_ERROR) : null,
                'productNumber' => $product->getProductNumber(),
                'manufacturerId' => $product->getManufacturerId(),
                'taxId' => $product->getTaxId(),
                'tagIds' => $product->getTagIds(),
                'categoryIds' => $product->getCategoryTree(),
                'propertyIds' => $product->getPropertyIds(),
                'optionIds' => $product->getOptionIds(),
                'options' => $product->getVariation(),
                'streamIds' => $product->getStreamIds(),
                'parentId' => $product->getParentId(),
                'stock' => $product->getStock(),
                'markAsTopseller' => $product->getMarkAsTopseller(),
                'createdAt' => $product->getCreatedAt()?->format(Defaults::STORAGE_DATE_TIME_FORMAT),
            ])
            ->setStates($product->getStates());

        $definition = new QuantityPriceDefinition(
            $this->getTierPrice($product, $quantity)->getUnitPrice(),
            $salesChannelContext->buildTaxRules((string) $product->getTaxId()),
            $quantity,
        );
        $lineItem->setPriceDefinition($definition);
        $lineItem->setPrice($this->quantityPriceCalculator->calculate($definition, $salesChannelContext));

        return $lineItem;
    }

    /**
     * the price of the first tier that holds the quantity, the last tier above all of them, the price without tiers
     */
    private function getTierPrice(SalesChannelProductEntity $product, int $quantity): CalculatedPrice
    {
        $price = $product->getCalculatedPrice();

        foreach ($product->getCalculatedPrices() as $price) {
            if ($quantity <= $price->getQuantity()) {
                break;
            }
        }

        return $price;
    }
}
