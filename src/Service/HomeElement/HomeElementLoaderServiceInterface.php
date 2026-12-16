<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\HomeElement;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementCollection;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

interface HomeElementLoaderServiceInterface
{
    /**
     * every element of the start page by position, each prepared by its kind
     */
    public function load(SalesChannelContext $salesChannelContext): HomeElementCollection;
}
