<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Dvsn\DemoshopFoundation\Service\Defaults\DemoCustomer;
use Shopware\Core\Checkout\Customer\CustomerCollection;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class CustomerLookupService implements CustomerLookupServiceInterface
{
    /**
     * @param EntityRepository<CustomerCollection> $customerRepository
     */
    public function __construct(
        private readonly EntityRepository $customerRepository,
    ) {
    }

    public function getDemoCustomer(Context $context): CustomerEntity
    {
        return $this->customerRepository->search(
            (new Criteria())
                ->addFilter(new EqualsFilter('email', DemoCustomer::EMAIL))
                ->setLimit(1),
            $context,
        )->getEntities()->first() ?? throw new \RuntimeException('the shop has no test customer ' . DemoCustomer::EMAIL);
    }

    public function getById(string $customerId, Context $context): CustomerEntity
    {
        return $this->customerRepository->search(new Criteria([$customerId]), $context)->getEntities()->first()
            ?? throw new \RuntimeException('the shop has no customer ' . $customerId);
    }
}
