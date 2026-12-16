<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SalesChannel\SalesChannelCollection;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

class SalesChannelLookupService implements SalesChannelLookupServiceInterface
{
    /**
     * @param EntityRepository<SalesChannelCollection> $salesChannelRepository
     */
    public function __construct(
        private readonly EntityRepository $salesChannelRepository,
    ) {
    }

    public function getStorefront(Context $context): SalesChannelEntity
    {
        $criteria = $this->criteria()
            ->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT))
            ->addSorting(new FieldSorting('createdAt'), new FieldSorting('id'))
            ->setLimit(1);

        return $this->salesChannelRepository->search($criteria, $context)->getEntities()->first()
            ?? throw new \RuntimeException('the shop has no storefront');
    }

    public function getById(string $salesChannelId, Context $context): SalesChannelEntity
    {
        return $this->salesChannelRepository->search($this->criteria([$salesChannelId]), $context)->getEntities()->first()
            ?? throw new \RuntimeException('the shop has no sales channel ' . $salesChannelId);
    }

    /**
     * @param list<string>|null $ids
     */
    private function criteria(?array $ids = null): Criteria
    {
        $criteria = new Criteria($ids);
        $criteria->getAssociation('domains')->addSorting(new FieldSorting('url'));

        return $criteria;
    }
}
