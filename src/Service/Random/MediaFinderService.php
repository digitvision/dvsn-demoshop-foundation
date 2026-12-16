<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Random;

use Shopware\Core\Content\Product\Aggregate\ProductMedia\ProductMediaCollection;
use Shopware\Core\Content\Product\Aggregate\ProductMedia\ProductMediaEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

class MediaFinderService implements MediaFinderServiceInterface
{
    /**
     * @param EntityRepository<ProductMediaCollection> $productMediaRepository
     */
    public function __construct(
        private readonly EntityRepository $productMediaRepository,
        private readonly RandomSelectorServiceInterface $randomSelectorService,
    ) {
    }

    public function findRandom(Context $context): ProductMediaEntity
    {
        // number of the product and position of the picture keep the list the same on every run
        $ids = $this->productMediaRepository->searchIds(
            (new Criteria())->addSorting(
                new FieldSorting('product.productNumber'),
                new FieldSorting('position'),
                new FieldSorting('media.fileName'),
            ),
            $context,
        )->getIds();

        $picked = $this->randomSelectorService->pickIds(array_map('strval', $ids), 1);

        return $this->productMediaRepository->search((new Criteria($picked))->addAssociation('media'), $context)->getEntities()->first()
            ?? throw new \RuntimeException('the picture of a product is gone');
    }
}
