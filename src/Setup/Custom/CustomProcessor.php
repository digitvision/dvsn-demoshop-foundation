<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Custom;

use Dvsn\DemoshopFoundation\Service\Defaults\DemoCustomer;
use Dvsn\DemoshopFoundation\Setup\Helper\AbstractCustomProcessor;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Language\LanguageEntity;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

/**
 * what makes a fresh shop a demo shop, once on the installation: no mail leaves the shop, the footer links imprint and
 * privacy policy, the storefront speaks german at its root and english under /en, the administration speaks german, and
 * the test customer exists. the test customer is written without flows, so no flow of the registration runs for him.
 */
class CustomProcessor extends AbstractCustomProcessor
{
    public function install(Context $context): void
    {
        $this->systemConfigService->set('core.mailerSettings.disableDelivery', true);

        $german = $this->getLanguage('de-DE', $context);
        $english = $this->getLanguage('en-GB', $context);

        $this->createLegalFooter($german->getId(), $english->getId(), $context);
        $this->addSecondDomain($german->getId(), $english->getId(), $context);
        $this->setAdministratorsToGerman((string) $german->getLocaleId(), $context);
        $context->state(fn (Context $context) => $this->createTestCustomer($german->getId(), $context), Context::SKIP_TRIGGER_FLOW);
    }

    /**
     * a root category "Katalog #2" with the folder "Rechtliche Hinweise" and links to imprint and privacy policy, the
     * footer of every active storefront
     */
    private function createLegalFooter(string $germanId, string $englishId, Context $context): void
    {
        $rootId = $this->categoryRepository->searchIds(
            (new Criteria())->addSorting(new FieldSorting('autoIncrement'))->setLimit(1),
            $context,
        )->firstId() ?? throw new \RuntimeException('the shop has no category');

        $catalogueId = Uuid::randomHex();
        $folderId = Uuid::randomHex();
        $imprintId = Uuid::randomHex();

        $this->categoryRepository->upsert([[
            'id' => $catalogueId,
            'afterCategoryId' => $rootId,
            'active' => true,
            'visible' => true,
            'type' => 'page',
            'translations' => [
                ['languageId' => $englishId, 'name' => 'Catalogue #2'],
                ['languageId' => $germanId, 'name' => 'Katalog #2'],
            ],
            'children' => [[
                'id' => $folderId,
                'active' => true,
                'visible' => true,
                'type' => 'folder',
                'translations' => [
                    ['languageId' => $englishId, 'name' => 'Legal information'],
                    ['languageId' => $germanId, 'name' => 'Rechtliche Hinweise'],
                ],
                'children' => [
                    [
                        'id' => $imprintId,
                        'active' => true,
                        'visible' => true,
                        'type' => 'link',
                        'translations' => [
                            ['languageId' => $englishId, 'name' => 'Imprint', 'linkType' => 'external', 'externalLink' => '/en/imprint'],
                            ['languageId' => $germanId, 'name' => 'Impressum', 'linkType' => 'external', 'externalLink' => '/impressum'],
                        ],
                    ],
                    [
                        'id' => Uuid::randomHex(),
                        'afterCategoryId' => $imprintId,
                        'active' => true,
                        'visible' => true,
                        'type' => 'link',
                        'translations' => [
                            ['languageId' => $englishId, 'name' => 'Privacy policy', 'linkType' => 'external', 'externalLink' => '/en/privacy-policy'],
                            ['languageId' => $germanId, 'name' => 'Datenschutz', 'linkType' => 'external', 'externalLink' => '/datenschutz'],
                        ],
                    ],
                ],
            ]],
        ]], $context);

        $storefrontIds = $this->salesChannelRepository->searchIds(
            (new Criteria())
                ->addFilter(new EqualsFilter('active', true))
                ->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT)),
            $context,
        )->getIds();

        $this->salesChannelRepository->update(
            array_map(static fn (string $id): array => ['id' => $id, 'footerCategoryId' => $catalogueId], array_map('strval', $storefrontIds)),
            $context,
        );
    }

    /**
     * the first storefront gets the language it lacks as a second domain: german at the root, english under /en
     */
    private function addSecondDomain(string $germanId, string $englishId, Context $context): void
    {
        $storefront = $this->getStorefront($context);
        $domain = $storefront->getDomains()?->first() ?? throw new \RuntimeException('the storefront has no domain');
        $host = str_replace(['https://', 'http://'], '', $domain->getUrl());

        if ($storefront->getLanguageId() === $germanId) {
            $this->salesChannelRepository->update([[
                'id' => $storefront->getId(),
                'languages' => [['id' => $englishId]],
                'domains' => [$this->domain('https://' . $host . '/en', $englishId, 'en-GB', $context)],
            ]], $context);
        }

        if ($storefront->getLanguageId() === $englishId) {
            $this->salesChannelRepository->update([[
                'id' => $storefront->getId(),
                'languages' => [['id' => $germanId]],
                'domains' => [
                    ['id' => $domain->getId(), 'url' => 'https://' . $host . '/en'],
                    $this->domain('https://' . $host, $germanId, 'de-DE', $context),
                ],
            ]], $context);
        }
    }

    private function setAdministratorsToGerman(string $localeId, Context $context): void
    {
        $userIds = array_map('strval', $this->userRepository->searchIds(new Criteria(), $context)->getIds());

        $this->userRepository->update(
            array_map(static fn (string $id): array => ['id' => $id, 'localeId' => $localeId], $userIds),
            $context,
        );
    }

    private function createTestCustomer(string $germanId, Context $context): void
    {
        $storefront = $this->getStorefront($context);
        $salutationId = $this->firstId(
            $this->salutationRepository->searchIds(
                (new Criteria())
                    ->addFilter(new EqualsFilter('salutationKey', 'mr'))
                    ->setLimit(1),
                $context,
            )->firstId(),
            'salutation mr',
        );
        $customerGroupId = $this->firstId(
            $this->customerGroupRepository->searchIds(
                (new Criteria())
                    ->addSorting(new FieldSorting('createdAt'), new FieldSorting('id'))
                    ->setLimit(1),
                $context,
            )->firstId(),
            'customer group',
        );
        $countryId = $this->firstId(
            $this->countryRepository->searchIds(
                (new Criteria())
                    ->addFilter(new EqualsFilter('iso', 'DE'))
                    ->setLimit(1),
                $context,
            )->firstId(),
            'country DE',
        );
        $customerId = Uuid::randomHex();
        $addressId = Uuid::randomHex();

        $this->customerRepository->create([[
            'id' => $customerId,
            'customerNumber' => DemoCustomer::NUMBER,
            'salesChannelId' => $storefront->getId(),
            'languageId' => $germanId,
            'groupId' => $customerGroupId,
            'defaultPaymentMethodId' => $storefront->getPaymentMethodId(),
            'salutationId' => $salutationId,
            'firstName' => DemoCustomer::FIRST_NAME,
            'lastName' => DemoCustomer::LAST_NAME,
            'email' => DemoCustomer::EMAIL,
            'password' => DemoCustomer::PASSWORD_HASH,
            'active' => true,
            'guest' => false,
            'accountType' => 'private',
            'firstLogin' => new \DateTimeImmutable(),
            'defaultShippingAddressId' => $addressId,
            'defaultBillingAddressId' => $addressId,
            'addresses' => [[
                'id' => $addressId,
                'customerId' => $customerId,
                'salutationId' => $salutationId,
                'firstName' => DemoCustomer::FIRST_NAME,
                'lastName' => DemoCustomer::LAST_NAME,
                'street' => DemoCustomer::STREET,
                'zipcode' => DemoCustomer::ZIPCODE,
                'city' => DemoCustomer::CITY,
                'countryId' => $countryId,
            ]],
        ]], $context);
    }

    /**
     * the write payload of a new domain of the storefront with the snippets of its language
     *
     * @return array<string, mixed>
     */
    private function domain(string $url, string $languageId, string $snippetSetIso, Context $context): array
    {
        $snippetSetId = $this->firstId(
            $this->snippetSetRepository->searchIds(
                (new Criteria())
                    ->addFilter(new EqualsFilter('iso', $snippetSetIso))
                    ->setLimit(1),
                $context,
            )->firstId(),
            'snippet set ' . $snippetSetIso,
        );

        return [
            'id' => Uuid::randomHex(),
            'url' => $url,
            'languageId' => $languageId,
            'currencyId' => Defaults::CURRENCY,
            'snippetSetId' => $snippetSetId,
            'hreflangUseOnlyLocale' => false,
        ];
    }

    private function getStorefront(Context $context): SalesChannelEntity
    {
        return $this->salesChannelRepository->search(
            (new Criteria())
                ->addFilter(new EqualsFilter('typeId', Defaults::SALES_CHANNEL_TYPE_STOREFRONT))
                ->addSorting(new FieldSorting('createdAt'), new FieldSorting('id'))
                ->addAssociation('domains')
                ->setLimit(1),
            $context,
        )->getEntities()->first() ?? throw new \RuntimeException('the shop has no storefront');
    }

    private function getLanguage(string $locale, Context $context): LanguageEntity
    {
        return $this->languageRepository->search(
            (new Criteria())->addFilter(new EqualsFilter('locale.code', $locale))->setLimit(1),
            $context,
        )->getEntities()->first() ?? throw new \RuntimeException('the shop has no language with the locale ' . $locale);
    }

    private function firstId(?string $id, string $what): string
    {
        return $id ?? throw new \RuntimeException('the shop has no ' . $what);
    }
}
