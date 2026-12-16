<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Dvsn\DemoshopFoundation\Struct\Catalog\ProductDraftStruct;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\Context;

interface ProductCreatorServiceInterface
{
    /**
     * an active product in one category with a picture as its cover, 100 in stock, visible in one sales channel
     */
    public function create(ProductDraftStruct $draft, Context $context): ProductEntity;
}
