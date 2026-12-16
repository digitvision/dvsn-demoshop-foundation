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

interface MediaCreatorServiceInterface
{
    /**
     * one of the pictures under Resources/product-images in the media of the products
     *
     * @return string the id of the new media
     */
    public function createFromPicture(string $fileName, Context $context): string;
}
