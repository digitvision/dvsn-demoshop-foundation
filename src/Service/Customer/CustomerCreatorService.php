<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Customer;

use Dvsn\DemoshopFoundation\Service\Defaults\CustomerNames;
use Dvsn\DemoshopFoundation\Service\Lookup\LanguageLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\SalesChannelLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Random\RandomSelectorServiceInterface;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerGroup\CustomerGroupCollection;
use Shopware\Core\Checkout\Customer\CustomerCollection;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Country\CountryCollection;
use Shopware\Core\System\Salutation\SalutationCollection;

class CustomerCreatorService implements CustomerCreatorServiceInterface
{
    /**
     * @param EntityRepository<CustomerCollection> $customerRepository
     * @param EntityRepository<CustomerGroupCollection> $customerGroupRepository
     * @param EntityRepository<SalutationCollection> $salutationRepository
     * @param EntityRepository<CountryCollection> $countryRepository
     */
    public function __construct(
        private readonly EntityRepository $customerRepository,
        private readonly EntityRepository $customerGroupRepository,
        private readonly EntityRepository $salutationRepository,
        private readonly EntityRepository $countryRepository,
        private readonly LanguageLookupServiceInterface $languageLookupService,
        private readonly SalesChannelLookupServiceInterface $salesChannelLookupService,
        private readonly RandomSelectorServiceInterface $randomSelectorService,
    ) {
    }

    public function create(?string $salesChannelId, Context $context): CustomerEntity
    {
        $salesChannel = $salesChannelId === null
            ? $this->salesChannelLookupService->getStorefront($context)
            : $this->salesChannelLookupService->getById($salesChannelId, $context);

        $salutationKey = $this->pick(CustomerNames::SALUTATIONS);
        $firstName = $this->pick(CustomerNames::FIRST_NAMES[$salutationKey]);
        $lastName = $this->pick(CustomerNames::LAST_NAMES);
        $city = $this->pick(CustomerNames::CITIES);
        $street = $this->pick(CustomerNames::STREETS);
        $provider = $this->pick(CustomerNames::EMAIL_PROVIDERS);
        $salutationId = $this->getSalutationId($salutationKey, $context);

        $id = Uuid::randomHex();
        $addressId = Uuid::randomHex();
        $email = strtr(mb_strtolower($firstName . '.' . $lastName), CustomerNames::EMAIL_LETTERS)
            . '-' . \sprintf('%08x', $this->randomSelectorService->pickNumber(0, 0x7FFFFFFF)) . '@' . $provider;

        $this->customerRepository->create([[
            'id' => $id,
            'customerNumber' => (string) $this->randomSelectorService->pickNumber(10000, 20000),
            'salesChannelId' => $salesChannel->getId(),
            'boundSalesChannelId' => $salesChannelId,
            'languageId' => $this->languageLookupService->getPair($context)->getGermanId(),
            'groupId' => $this->getCustomerGroupId($context),
            'defaultPaymentMethodId' => $salesChannel->getPaymentMethodId(),
            'salutationId' => $salutationId,
            'firstName' => $firstName,
            'lastName' => $lastName,
            'email' => $email,
            'password' => \sprintf('%08x%08x%08x%08x', $this->pickWord(), $this->pickWord(), $this->pickWord(), $this->pickWord()),
            'active' => true,
            'guest' => false,
            'accountType' => CustomerEntity::ACCOUNT_TYPE_PRIVATE,
            'firstLogin' => new \DateTimeImmutable(),
            'defaultShippingAddressId' => $addressId,
            'defaultBillingAddressId' => $addressId,
            'addresses' => [[
                'id' => $addressId,
                'customerId' => $id,
                'salutationId' => $salutationId,
                'firstName' => $firstName,
                'lastName' => $lastName,
                'street' => $street . ' ' . $this->randomSelectorService->pickNumber(5, 150),
                'zipcode' => (string) $this->randomSelectorService->pickNumber(10000, 95000),
                'city' => $city,
                'countryId' => $this->getCountryId($context),
            ]],
        ]], $context);

        return $this->customerRepository->search(new Criteria([$id]), $context)->getEntities()->first()
            ?? throw new \RuntimeException('the customer ' . $email . ' was not created');
    }

    /**
     * @param list<string> $values
     */
    private function pick(array $values): string
    {
        return $values[$this->randomSelectorService->pickIndex(\count($values))];
    }

    /**
     * a part of the password nobody signs in with; it takes one draw like each other value of the customer
     */
    private function pickWord(): int
    {
        return $this->randomSelectorService->pickNumber(0, 0x7FFFFFFF);
    }

    private function getSalutationId(string $key, Context $context): string
    {
        return $this->salutationRepository->searchIds(
            (new Criteria())->addFilter(new EqualsFilter('salutationKey', $key))->setLimit(1),
            $context,
        )->firstId() ?? throw new \RuntimeException('the shop has no salutation ' . $key);
    }

    private function getCustomerGroupId(Context $context): string
    {
        return $this->customerGroupRepository->searchIds(
            (new Criteria())->addSorting(new FieldSorting('createdAt'), new FieldSorting('id'))->setLimit(1),
            $context,
        )->firstId() ?? throw new \RuntimeException('the shop has no customer group');
    }

    private function getCountryId(Context $context): string
    {
        return $this->countryRepository->searchIds(
            (new Criteria())->addFilter(new EqualsFilter('iso', CustomerNames::COUNTRY))->setLimit(1),
            $context,
        )->firstId() ?? throw new \RuntimeException('the shop has no country ' . CustomerNames::COUNTRY);
    }
}
