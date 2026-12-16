<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Framework\Context;

interface CategoryLookupServiceInterface
{
    /**
     * the newest category directly under the first root category, the last entry of the main navigation
     */
    public function getLast(Context $context): CategoryEntity;
}
