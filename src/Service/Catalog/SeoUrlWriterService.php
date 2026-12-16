<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Seo\SeoUrlUpdater;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Storefront\Framework\Seo\SeoUrlRoute\NavigationPageSeoUrlRoute;
use Shopware\Storefront\Framework\Seo\SeoUrlRoute\ProductPageSeoUrlRoute;

class SeoUrlWriterService implements SeoUrlWriterServiceInterface
{
    /**
     * @param EntityRepository<ProductCollection> $productRepository
     * @param EntityRepository<CategoryCollection> $categoryRepository
     */
    public function __construct(
        private readonly SeoUrlUpdater $seoUrlUpdater,
        private readonly EntityRepository $productRepository,
        private readonly EntityRepository $categoryRepository,
    ) {
    }

    public function writeAll(Context $context): void
    {
        $productIds = array_map('strval', $this->productRepository->searchIds(new Criteria(), $context)->getIds());
        $categoryIds = array_map('strval', $this->categoryRepository->searchIds(new Criteria(), $context)->getIds());

        if ($productIds !== []) {
            $this->seoUrlUpdater->update(ProductPageSeoUrlRoute::ROUTE_NAME, $productIds);
        }

        if ($categoryIds !== []) {
            $this->seoUrlUpdater->update(NavigationPageSeoUrlRoute::ROUTE_NAME, $categoryIds);
        }
    }
}
