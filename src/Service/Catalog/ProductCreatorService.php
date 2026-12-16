<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Dvsn\DemoshopFoundation\Service\Defaults\ProductDefaults;
use Dvsn\DemoshopFoundation\Service\Lookup\LanguageLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\SalesChannelLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\TaxLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Random\MediaFinderServiceInterface;
use Dvsn\DemoshopFoundation\Struct\Catalog\ProductDraftStruct;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;

class ProductCreatorService implements ProductCreatorServiceInterface
{
    /**
     * @param EntityRepository<ProductCollection> $productRepository
     */
    public function __construct(
        private readonly EntityRepository $productRepository,
        private readonly MediaFinderServiceInterface $mediaFinderService,
        private readonly SalesChannelLookupServiceInterface $salesChannelLookupService,
        private readonly TaxLookupServiceInterface $taxLookupService,
        private readonly LanguageLookupServiceInterface $languageLookupService,
    ) {
    }

    public function create(ProductDraftStruct $draft, Context $context): ProductEntity
    {
        $mediaId = $draft->getMediaId() ?? $this->mediaFinderService->findRandom($context)->getMediaId();
        $salesChannelId = $draft->getSalesChannelId() ?? $this->salesChannelLookupService->getStorefront($context)->getId();
        $taxId = $draft->getTaxId() ?? $this->taxLookupService->getFirst($context)->getId();
        $languages = $this->languageLookupService->getPair($context);

        $id = Uuid::randomHex();
        $productMediaId = Uuid::randomHex();

        $this->productRepository->create([[
            'id' => $id,
            'productNumber' => $draft->getNumber(),
            'active' => true,
            'stock' => ProductDefaults::STOCK,
            'taxId' => $taxId,
            'price' => [[
                'currencyId' => Defaults::CURRENCY,
                'net' => $draft->getNetPrice(),
                'gross' => $draft->getGrossPrice(),
                'linked' => true,
            ]],
            'translations' => [
                ['languageId' => $languages->getGermanId(), 'name' => $draft->getGermanName(), 'description' => ProductDefaults::DESCRIPTION],
                ['languageId' => $languages->getEnglishId(), 'name' => $draft->getEnglishName(), 'description' => ProductDefaults::DESCRIPTION],
            ],
            'media' => [[
                'id' => $productMediaId,
                'mediaId' => $mediaId,
                'position' => 0,
            ]],
            'coverId' => $productMediaId,
            'visibilities' => [[
                'id' => Uuid::randomHex(),
                'salesChannelId' => $salesChannelId,
                'visibility' => $draft->getVisibility() ?? ProductDefaults::VISIBILITY,
            ]],
            'categories' => [['id' => $draft->getCategoryId()]],
        ]], $context);

        return $this->productRepository->search(new Criteria([$id]), $context)->getEntities()->first()
            ?? throw new \RuntimeException('the product ' . $draft->getNumber() . ' was not created');
    }
}
