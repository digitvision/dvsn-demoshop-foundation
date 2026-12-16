<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Struct\HomeElement;

use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\Struct\Struct;

/**
 * the products of a product element of the start page, as the listing template of the storefront reads them
 */
class ElementProductsStruct extends Struct
{
    /**
     * @param EntitySearchResult<\Shopware\Core\Content\Product\SalesChannel\SalesChannelProductCollection> $products
     */
    public function __construct(
        protected EntitySearchResult $products,
    ) {
    }

    /**
     * @return EntitySearchResult<\Shopware\Core\Content\Product\SalesChannel\SalesChannelProductCollection>
     */
    public function getProducts(): EntitySearchResult
    {
        return $this->products;
    }
}
