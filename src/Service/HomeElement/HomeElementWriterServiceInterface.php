<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\HomeElement;

use Shopware\Core\Framework\Context;

interface HomeElementWriterServiceInterface
{
    /**
     * a box of the given kind (info, success, warning, danger) with german and english HTML
     */
    public function writeAlert(int $position, string $alertType, string $germanContent, string $englishContent, Context $context): void;

    /**
     * free HTML in german and english
     */
    public function writeContent(int $position, string $germanContent, string $englishContent, Context $context): void;

    /**
     * a list of products
     *
     * @param list<string> $productIds
     */
    public function writeProducts(int $position, array $productIds, Context $context): void;
}
