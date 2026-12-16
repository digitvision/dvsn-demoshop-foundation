<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service;

use Dvsn\DemoshopFoundation\Service\Catalog\CategoryCreatorServiceInterface;
use Dvsn\DemoshopFoundation\Service\Catalog\ProductCreatorServiceInterface;
use Dvsn\DemoshopFoundation\Service\Catalog\ProductStreamCreatorServiceInterface;
use Dvsn\DemoshopFoundation\Service\Catalog\SeoUrlWriterServiceInterface;
use Dvsn\DemoshopFoundation\Service\Context\ContextBuilderServiceInterface;
use Dvsn\DemoshopFoundation\Service\Customer\CustomerCreatorServiceInterface;
use Dvsn\DemoshopFoundation\Service\HomeElement\HomeElementWriterServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\CategoryLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\LanguageLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\RuleLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\SalesChannelLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\TaxLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Placeholder\PlaceholderPatcherServiceInterface;
use Dvsn\DemoshopFoundation\Service\Promotion\PromotionCreatorServiceInterface;
use Dvsn\DemoshopFoundation\Service\Random\MediaFinderServiceInterface;
use Dvsn\DemoshopFoundation\Service\Random\ProductFinderServiceInterface;
use Dvsn\DemoshopFoundation\Service\Random\RuleFinderServiceInterface;
use Dvsn\DemoshopFoundation\Service\SalesChannel\SalesChannelCreatorServiceInterface;
use Dvsn\DemoshopFoundation\Struct\Catalog\CategoryDraftStruct;
use Dvsn\DemoshopFoundation\Struct\Catalog\ProductDraftStruct;
use Dvsn\DemoshopFoundation\Struct\Promotion\PromotionDraftStruct;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Promotion\PromotionEntity;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Product\Aggregate\ProductMedia\ProductMediaEntity;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Content\ProductStream\ProductStreamEntity;
use Shopware\Core\Content\Rule\RuleEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Shopware\Core\System\Tax\TaxEntity;

/**
 * the service the seed scripts of the demo shops call most. its signatures are a contract with those scripts
 * (FixtureApiContractTest): every method forwards to one service and gives the result back in the form the scripts
 * know. a method of this class has no context of its caller and builds the context of a console run.
 */
class BaseService
{
    public function __construct(
        private readonly ContextBuilderServiceInterface $contextBuilderService,
        private readonly LanguageLookupServiceInterface $languageLookupService,
        private readonly SalesChannelLookupServiceInterface $salesChannelLookupService,
        private readonly TaxLookupServiceInterface $taxLookupService,
        private readonly RuleLookupServiceInterface $ruleLookupService,
        private readonly CategoryLookupServiceInterface $categoryLookupService,
        private readonly MediaFinderServiceInterface $mediaFinderService,
        private readonly RuleFinderServiceInterface $ruleFinderService,
        private readonly ProductFinderServiceInterface $productFinderService,
        private readonly CategoryCreatorServiceInterface $categoryCreatorService,
        private readonly ProductCreatorServiceInterface $productCreatorService,
        private readonly ProductStreamCreatorServiceInterface $productStreamCreatorService,
        private readonly SeoUrlWriterServiceInterface $seoUrlWriterService,
        private readonly CustomerCreatorServiceInterface $customerCreatorService,
        private readonly PromotionCreatorServiceInterface $promotionCreatorService,
        private readonly SalesChannelCreatorServiceInterface $salesChannelCreatorService,
        private readonly PlaceholderPatcherServiceInterface $placeholderPatcherService,
        private readonly HomeElementWriterServiceInterface $homeElementWriterService,
    ) {
    }

    /**
     * the ids of the german and the english language under the keys de and en
     *
     * @return array<string, string>
     */
    public function getLanguages(): array
    {
        $pair = $this->languageLookupService->getPair(Context::createCLIContext());

        return [
            'de' => $pair->getGermanId(),
            'en' => $pair->getEnglishId(),
        ];
    }

    public function getDefaultSalesChannel(): SalesChannelEntity
    {
        return $this->salesChannelLookupService->getStorefront(Context::createCLIContext());
    }

    public function getDefaultTax(): TaxEntity
    {
        return $this->taxLookupService->getFirst(Context::createCLIContext());
    }

    public function getDefaultRule(): RuleEntity
    {
        return $this->ruleLookupService->getAlwaysValid(Context::createCLIContext());
    }

    public function getRandomMedia(): MediaEntity
    {
        return $this->mediaFinderService->findRandom(Context::createCLIContext())->getMedia()
            ?? throw new \RuntimeException('the picture of a product has no media');
    }

    public function getRandomRule(): RuleEntity
    {
        return $this->ruleFinderService->findRandom(Context::createCLIContext());
    }

    /**
     * @return list<SalesChannelProductEntity>
     */
    public function getRandomProducts(int $quantity, SalesChannelContext $salesChannelContext): array
    {
        return array_values($this->productFinderService->findRandom($quantity, $salesChannelContext)->getElements());
    }

    public function getSalesChannelContext(?CustomerEntity $customer = null, ?string $salesChannelId = null): SalesChannelContext
    {
        return $this->contextBuilderService->build($customer?->getId(), $salesChannelId, Context::createCLIContext());
    }

    public function createPromotion(string $name, string $code, string $type = 'percentage', float $value = 10.0): PromotionEntity
    {
        return $this->promotionCreatorService->create(new PromotionDraftStruct($name, $code, $type, $value), Context::createCLIContext());
    }

    public function createProductStreamAllProducts(): ProductStreamEntity
    {
        return $this->productStreamCreatorService->createAllProducts(Context::createCLIContext());
    }

    public function getLastCategory(): CategoryEntity
    {
        return $this->categoryLookupService->getLast(Context::createCLIContext());
    }

    public function createCategory(string $deName, string $enName, ?string $parentId = null, ?string $afterCategoryId = null): CategoryEntity
    {
        return $this->categoryCreatorService->create(
            new CategoryDraftStruct($deName, $enName, $parentId, $afterCategoryId),
            Context::createCLIContext(),
        );
    }

    public function createProduct(
        string $deName,
        string $enName,
        string $number,
        float $netPrice,
        float $grossPrice,
        CategoryEntity $category,
        ?ProductMediaEntity $productMedia = null,
        ?SalesChannelEntity $salesChannel = null,
        ?TaxEntity $tax = null,
        ?int $visibility = null,
    ): ProductEntity {
        $draft = new ProductDraftStruct(
            $deName,
            $enName,
            $number,
            $netPrice,
            $grossPrice,
            $category->getId(),
            $productMedia?->getMediaId(),
            $salesChannel?->getId(),
            $tax?->getId(),
            $visibility,
        );

        return $this->productCreatorService->create($draft, Context::createCLIContext());
    }

    /**
     * @param list<string> $productIds
     */
    public function createHomeElementProducts(array $productIds, int $position): void
    {
        $this->homeElementWriterService->writeProducts($position, $productIds, Context::createCLIContext());
    }

    public function createHomeElementAlert(string $deContent, string $enContent, int $position, string $type = 'info'): void
    {
        $this->homeElementWriterService->writeAlert($position, $type, $deContent, $enContent, Context::createCLIContext());
    }

    public function createHomeElementContent(string $deContent, string $enContent, int $position): void
    {
        $this->homeElementWriterService->writeContent($position, $deContent, $enContent, Context::createCLIContext());
    }

    public function parseSql(string $query): string
    {
        return $this->placeholderPatcherService->patchSql($query, Context::createCLIContext());
    }

    /**
     * @param array<mixed> $arr
     *
     * @return array<mixed>
     */
    public function parseArray(array $arr): array
    {
        return $this->placeholderPatcherService->patchArray($arr, Context::createCLIContext());
    }

    public function createCustomer(?SalesChannelEntity $salesChannel = null): CustomerEntity
    {
        return $this->customerCreatorService->create($salesChannel?->getId(), Context::createCLIContext());
    }

    public function createSalesChannel(string $name, string $url): SalesChannelEntity
    {
        return $this->salesChannelCreatorService->create($name, $url, Context::createCLIContext());
    }

    public function regenerateSeoUrls(): void
    {
        $this->seoUrlWriterService->writeAll(Context::createCLIContext());
    }
}
