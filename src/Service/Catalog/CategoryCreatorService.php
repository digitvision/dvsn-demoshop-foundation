<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Dvsn\DemoshopFoundation\Service\Lookup\CategoryLookupServiceInterface;
use Dvsn\DemoshopFoundation\Struct\Catalog\CategoryDraftStruct;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;

class CategoryCreatorService implements CategoryCreatorServiceInterface
{
    /**
     * @param EntityRepository<CategoryCollection> $categoryRepository
     */
    public function __construct(
        private readonly EntityRepository $categoryRepository,
        private readonly CategoryLookupServiceInterface $categoryLookupService,
    ) {
    }

    public function create(CategoryDraftStruct $draft, Context $context): CategoryEntity
    {
        $parentId = $draft->getParentId();
        $afterCategoryId = $draft->getAfterCategoryId();

        if ($parentId === null && $afterCategoryId === null) {
            $last = $this->categoryLookupService->getLast($context);
            $parentId = $last->getParentId();
            $afterCategoryId = $last->getId();
        }

        $id = Uuid::randomHex();

        $this->categoryRepository->create([[
            'id' => $id,
            'parentId' => $parentId,
            'afterCategoryId' => $afterCategoryId,
            'active' => true,
            'visible' => true,
            'type' => 'page',
            'name' => [
                'de-DE' => $draft->getGermanName(),
                'en-GB' => $draft->getEnglishName(),
            ],
        ]], $context);

        return $this->categoryRepository->search(new Criteria([$id]), $context)->getEntities()->first()
            ?? throw new \RuntimeException('the category ' . $draft->getGermanName() . ' was not created');
    }
}
