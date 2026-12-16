<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Storefront\Page\Home;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementCollection;
use Shopware\Storefront\Page\Page;

/**
 * the start page of the demo shop: the elements in their order
 */
class HomePage extends Page
{
    protected HomeElementCollection $elements;

    public function getElements(): HomeElementCollection
    {
        return $this->elements;
    }

    public function setElements(HomeElementCollection $elements): void
    {
        $this->elements = $elements;
    }
}
