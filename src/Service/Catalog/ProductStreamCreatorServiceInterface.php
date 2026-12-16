<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Shopware\Core\Content\ProductStream\ProductStreamEntity;
use Shopware\Core\Framework\Context;

interface ProductStreamCreatorServiceInterface
{
    /**
     * a dynamic product group "all products" of every active product
     */
    public function createAllProducts(Context $context): ProductStreamEntity;
}
