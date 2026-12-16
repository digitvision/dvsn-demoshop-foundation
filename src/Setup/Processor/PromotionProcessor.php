<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Processor;

use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\Setup\Helper\AbstractProcessor;
use Dvsn\DemoshopFoundation\Setup\Helper\DatabaseTrait;
use Dvsn\DemoshopFoundation\Setup\Helper\DeliveryTrait;
use Dvsn\DemoshopFoundation\Setup\Helper\TranslationTrait;
use Shopware\Core\Checkout\Promotion\PromotionCollection;
use Shopware\Core\Checkout\Promotion\PromotionDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;

/**
 * the promotions it is given, with their discounts: a promotion is created where the shop does not have it, for every
 * sales channel of the shop, and never written again, so a promotion the shop changed, switched off or deleted stays as
 * it is. the uninstall leaves the promotions, because customers may hold codes of them.
 */
class PromotionProcessor extends AbstractProcessor
{
    use DatabaseTrait;
    use DeliveryTrait;
    use TranslationTrait;

    /**
     * @param EntityRepository<PromotionCollection> $promotionRepository
     * @param list<array<string, mixed>> $promotions
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly EntityRepository $promotionRepository,
        protected readonly array $promotions,
    ) {
    }

    public function install(Context $context): void
    {
        $this->createMissing($this->getFirstVersion($this->promotions), $context);
    }

    public function update(string $previousVersion, Context $context): void
    {
        $this->createMissing($this->getDeliveredAfter($this->promotions, $previousVersion), $context);
    }

    /**
     * @param list<array<string, mixed>> $promotions
     */
    private function createMissing(array $promotions, Context $context): void
    {
        $missing = array_values(array_filter($promotions, fn (array $promotion): bool => !$this->exists(PromotionDefinition::ENTITY_NAME, $promotion['id'])));

        if ($missing === []) {
            return;
        }

        $salesChannelIds = $this->connection->createQueryBuilder()
            ->select('LOWER(HEX(id))')
            ->from(SalesChannelDefinition::ENTITY_NAME)
            ->executeQuery()
            ->fetchFirstColumn();

        $this->promotionRepository->create(array_map(fn (array $promotion): array => [
            ...$this->parseTranslations($promotion),
            'salesChannels' => array_map(static fn (mixed $salesChannelId): array => ['salesChannelId' => $salesChannelId, 'priority' => 1], $salesChannelIds),
        ], $missing), $context);
    }
}
