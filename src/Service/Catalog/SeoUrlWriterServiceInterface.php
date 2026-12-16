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

interface SeoUrlWriterServiceInterface
{
    /**
     * the seo urls of every product and every category, after a seed script created or renamed them
     */
    public function writeAll(Context $context): void;
}
