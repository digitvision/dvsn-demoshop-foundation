<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Random;

use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductCollection;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

interface ProductFinderServiceInterface
{
    /**
     * the given number of different products a customer can buy in the sales channel, none with variants of its own;
     * if the sales channel shows fewer, all of them
     */
    public function findRandom(int $quantity, SalesChannelContext $salesChannelContext): SalesChannelProductCollection;
}
