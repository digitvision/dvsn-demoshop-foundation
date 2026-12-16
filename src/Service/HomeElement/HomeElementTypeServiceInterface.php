<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\HomeElement;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

/**
 * one kind of element of the start page; a new kind is a class with this interface and the tag
 * dvsn_demoshop_foundation.home_element_type
 */
interface HomeElementTypeServiceInterface
{
    /**
     * the value of the field type of the elements of this kind
     */
    public function getName(): string;

    /**
     * fills in what the element leaves out and loads what it shows, before the start page renders it
     */
    public function prepare(HomeElementEntity $element, SalesChannelContext $salesChannelContext): void;
}
