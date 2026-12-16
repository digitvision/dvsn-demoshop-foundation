<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\SalesChannel;

use Dvsn\DemoshopFoundation\Service\Lookup\LanguageLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\SalesChannelLookupServiceInterface;
use Shopware\Core\Checkout\Payment\PaymentMethodCollection;
use Shopware\Core\Checkout\Shipping\ShippingMethodCollection;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityCollection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Api\Util\AccessKeyHelper;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Country\CountryCollection;
use Shopware\Core\System\SalesChannel\SalesChannelCollection;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

class SalesChannelCreatorService implements SalesChannelCreatorServiceInterface
{
    /**
     * @param EntityRepository<SalesChannelCollection> $salesChannelRepository
     * @param EntityRepository<CountryCollection> $countryRepository
     * @param EntityRepository<PaymentMethodCollection> $paymentMethodRepository
     * @param EntityRepository<ShippingMethodCollection> $shippingMethodRepository
     * @param EntityRepository<ProductVisibilityCollection> $productVisibilityRepository
     */
    public function __construct(
        private readonly EntityRepository $salesChannelRepository,
        private readonly EntityRepository $countryRepository,
        private readonly EntityRepository $paymentMethodRepository,
        private readonly EntityRepository $shippingMethodRepository,
        private readonly EntityRepository $productVisibilityRepository,
        private readonly SalesChannelLookupServiceInterface $salesChannelLookupService,
        private readonly LanguageLookupServiceInterface $languageLookupService,
    ) {
    }

    public function create(string $name, string $url, Context $context): SalesChannelEntity
    {
        $storefront = $this->salesChannelLookupService->getStorefront($context);
        $germanId = $this->languageLookupService->getPair($context)->getGermanId();
        $germanDomain = $storefront->getDomains()?->filterByProperty('languageId', $germanId)->first()
            ?? throw new \RuntimeException('the storefront has no german domain');
        $countryId = $this->countryRepository->searchIds((new Criteria())->addFilter(new EqualsFilter('iso', 'DE'))->setLimit(1), $context)->firstId()
            ?? throw new \RuntimeException('the shop has no country DE');
        $paymentMethodIds = $this->activeIds($this->paymentMethodRepository, $context);
        $shippingMethodIds = $this->activeIds($this->shippingMethodRepository, $context);
        $id = Uuid::randomHex();

        $this->salesChannelRepository->create([[
            'id' => $id,
            'name' => $name,
            'typeId' => $storefront->getTypeId(),
            'accessKey' => AccessKeyHelper::generateAccessKey('sales-channel'),
            'active' => true,
            'languageId' => $germanId,
            'languages' => [['id' => $germanId]],
            'currencyId' => Defaults::CURRENCY,
            'currencies' => [['id' => Defaults::CURRENCY]],
            'countryId' => $countryId,
            'countries' => [['id' => $countryId]],
            'customerGroupId' => $storefront->getCustomerGroupId(),
            'navigationCategoryId' => $storefront->getNavigationCategoryId(),
            'taxCalculationType' => $storefront->getTaxCalculationType(),
            'paymentMethodId' => $paymentMethodIds[0] ?? throw new \RuntimeException('the shop has no active payment method'),
            'paymentMethods' => array_map(static fn (string $methodId): array => ['id' => $methodId], $paymentMethodIds),
            'shippingMethodId' => $shippingMethodIds[0] ?? throw new \RuntimeException('the shop has no active shipping method'),
            'shippingMethods' => array_map(static fn (string $methodId): array => ['id' => $methodId], $shippingMethodIds),
            'domains' => [[
                'id' => Uuid::randomHex(),
                'url' => $url,
                'languageId' => $germanId,
                'currencyId' => Defaults::CURRENCY,
                'snippetSetId' => $germanDomain->getSnippetSetId(),
                'hreflangUseOnlyLocale' => false,
            ]],
        ]], $context);

        $this->copyVisibilities($storefront->getId(), $id, $context);

        return $this->salesChannelLookupService->getById($id, $context);
    }

    /**
     * the active methods by position
     *
     * @param EntityRepository<PaymentMethodCollection>|EntityRepository<ShippingMethodCollection> $repository
     *
     * @return list<string>
     */
    private function activeIds(EntityRepository $repository, Context $context): array
    {
        $ids = $repository->searchIds(
            (new Criteria())
                ->addFilter(new EqualsFilter('active', true))
                ->addSorting(new FieldSorting('position'), new FieldSorting('id')),
            $context,
        )->getIds();

        return array_map('strval', $ids);
    }

    private function copyVisibilities(string $fromId, string $toId, Context $context): void
    {
        $visibilities = $this->productVisibilityRepository->search(
            (new Criteria())->addFilter(new EqualsFilter('salesChannelId', $fromId)),
            $context,
        )->getEntities();

        $rows = [];
        foreach ($visibilities as $visibility) {
            $rows[] = [
                'id' => Uuid::randomHex(),
                'productId' => $visibility->getProductId(),
                'salesChannelId' => $toId,
                'visibility' => $visibility->getVisibility(),
            ];
        }

        if ($rows !== []) {
            $this->productVisibilityRepository->create($rows, $context);
        }
    }
}
