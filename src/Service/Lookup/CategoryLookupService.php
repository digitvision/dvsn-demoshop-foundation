<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

class CategoryLookupService implements CategoryLookupServiceInterface
{
    /**
     * @param EntityRepository<CategoryCollection> $categoryRepository
     */
    public function __construct(
        private readonly EntityRepository $categoryRepository,
    ) {
    }

    public function getLast(Context $context): CategoryEntity
    {
        $rootId = $this->categoryRepository->searchIds(
            (new Criteria())
                ->addFilter(new EqualsFilter('level', 1))
                ->addSorting(new FieldSorting('autoIncrement'))
                ->setLimit(1),
            $context,
        )->firstId() ?? throw new \RuntimeException('the shop has no root category');

        return $this->categoryRepository->search(
            (new Criteria())
                ->addFilter(new EqualsFilter('parentId', $rootId))
                ->addSorting(new FieldSorting('autoIncrement', FieldSorting::DESCENDING))
                ->setLimit(1),
            $context,
        )->getEntities()->first() ?? throw new \RuntimeException('the first root category has no child');
    }
}
