<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Random;

use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class ProductFinderService implements ProductFinderServiceInterface
{
    /**
     * @param SalesChannelRepository<SalesChannelProductCollection> $salesChannelProductRepository
     */
    public function __construct(
        private readonly SalesChannelRepository $salesChannelProductRepository,
        private readonly RandomSelectorServiceInterface $randomSelectorService,
    ) {
    }

    public function findRandom(int $quantity, SalesChannelContext $salesChannelContext): SalesChannelProductCollection
    {
        // the repository of the sales channel leaves out what the customer cannot see; the product number keeps the
        // list the same on every run
        $ids = $this->salesChannelProductRepository->searchIds(
            (new Criteria())
                ->addFilter(new MultiFilter(MultiFilter::CONNECTION_OR, [
                    new EqualsFilter('childCount', 0),
                    new EqualsFilter('childCount', null),
                ]))
                ->addSorting(new FieldSorting('productNumber')),
            $salesChannelContext,
        )->getIds();

        // a seed script may ask for more than the sales channel shows; it gets every product the sales channel shows
        $picked = $this->randomSelectorService->pickIds(array_map('strval', $ids), min($quantity, \count($ids)));

        $products = $this->salesChannelProductRepository->search(
            (new Criteria($picked))->addAssociations(['cover.media', 'options.group', 'categories', 'properties.group', 'media']),
            $salesChannelContext,
        )->getEntities();
        $products->sortByIdArray($picked);

        return $products;
    }
}
