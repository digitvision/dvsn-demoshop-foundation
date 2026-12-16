<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Promotion;

use Dvsn\DemoshopFoundation\Struct\Promotion\PromotionDraftStruct;
use Shopware\Core\Checkout\Promotion\PromotionEntity;
use Shopware\Core\Framework\Context;

interface PromotionCreatorServiceInterface
{
    /**
     * an active promotion with a code for the storefront, a discount on the whole cart, not combinable with others
     */
    public function create(PromotionDraftStruct $draft, Context $context): PromotionEntity;
}
