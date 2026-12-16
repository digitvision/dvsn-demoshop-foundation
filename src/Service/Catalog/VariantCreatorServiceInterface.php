<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Shopware\Core\Framework\Context;

interface VariantCreatorServiceInterface
{
    /**
     * the colours yellow and green for the t-shirt of the demo data, with a picture as cover of every variant; a
     * t-shirt that has them already stays as it is
     */
    public function addTshirtColours(Context $context): void;
}
