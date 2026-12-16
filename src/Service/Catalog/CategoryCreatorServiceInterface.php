<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Dvsn\DemoshopFoundation\Struct\Catalog\CategoryDraftStruct;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Framework\Context;

interface CategoryCreatorServiceInterface
{
    /**
     * an active, visible page category with german and english name
     */
    public function create(CategoryDraftStruct $draft, Context $context): CategoryEntity;
}
