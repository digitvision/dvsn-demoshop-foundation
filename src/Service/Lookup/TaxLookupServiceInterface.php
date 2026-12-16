<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Shopware\Core\Framework\Context;
use Shopware\Core\System\Tax\TaxEntity;

interface TaxLookupServiceInterface
{
    /**
     * the tax rate at the first position, the standard rate of the shop
     */
    public function getFirst(Context $context): TaxEntity;
}
