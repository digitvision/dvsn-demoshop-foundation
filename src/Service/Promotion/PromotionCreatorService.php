<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Promotion;

use Dvsn\DemoshopFoundation\Service\Lookup\SalesChannelLookupServiceInterface;
use Dvsn\DemoshopFoundation\Struct\Promotion\PromotionDraftStruct;
use Shopware\Core\Checkout\Promotion\PromotionCollection;
use Shopware\Core\Checkout\Promotion\PromotionEntity;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;

class PromotionCreatorService implements PromotionCreatorServiceInterface
{
    /**
     * redemptions per code and per customer; the demo resets every night
     */
    private const MAX_REDEMPTIONS = 999;

    /**
     * @param EntityRepository<PromotionCollection> $promotionRepository
     */
    public function __construct(
        private readonly EntityRepository $promotionRepository,
        private readonly SalesChannelLookupServiceInterface $salesChannelLookupService,
    ) {
    }

    public function create(PromotionDraftStruct $draft, Context $context): PromotionEntity
    {
        $id = Uuid::randomHex();

        $this->promotionRepository->create([[
            'id' => $id,
            'active' => true,
            'maxRedemptionsGlobal' => self::MAX_REDEMPTIONS,
            'maxRedemptionsPerCustomer' => self::MAX_REDEMPTIONS,
            'code' => $draft->getCode(),
            'useCodes' => true,
            'customerRestriction' => false,
            'preventCombination' => true,
            'discounts' => [[
                'id' => Uuid::randomHex(),
                'scope' => 'cart',
                'type' => $draft->getDiscountType(),
                'value' => $draft->getValue(),
                'considerAdvancedRules' => false,
                'sorterKey' => 'PRICE_ASC',
                'applierKey' => 'ALL',
                'usageKey' => 'ALL',
            ]],
            'translations' => [
                Defaults::LANGUAGE_SYSTEM => ['name' => $draft->getName()],
            ],
            'salesChannels' => [[
                'id' => Uuid::randomHex(),
                'priority' => 1,
                'salesChannelId' => $this->salesChannelLookupService->getStorefront($context)->getId(),
            ]],
        ]], $context);

        return $this->promotionRepository->search(new Criteria([$id]), $context)->getEntities()->first()
            ?? throw new \RuntimeException('the promotion ' . $draft->getCode() . ' was not created');
    }
}
