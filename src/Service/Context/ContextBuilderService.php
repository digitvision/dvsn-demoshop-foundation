<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Context;

use Dvsn\DemoshopFoundation\Service\Lookup\CustomerLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lookup\SalesChannelLookupServiceInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\Context\AbstractSalesChannelContextFactory;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextService;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class ContextBuilderService implements ContextBuilderServiceInterface
{
    public function __construct(
        private readonly AbstractSalesChannelContextFactory $salesChannelContextFactory,
        private readonly CustomerLookupServiceInterface $customerLookupService,
        private readonly SalesChannelLookupServiceInterface $salesChannelLookupService,
    ) {
    }

    public function build(?string $customerId, ?string $salesChannelId, Context $context): SalesChannelContext
    {
        $customer = $customerId === null
            ? $this->customerLookupService->getDemoCustomer($context)
            : $this->customerLookupService->getById($customerId, $context);
        $salesChannel = $salesChannelId === null
            ? $this->salesChannelLookupService->getStorefront($context)
            : $this->salesChannelLookupService->getById($salesChannelId, $context);
        $domain = $salesChannel->getDomains()?->first()
            ?? throw new \RuntimeException('the sales channel ' . $salesChannel->getId() . ' has no domain');

        return $this->salesChannelContextFactory->create(
            Uuid::randomHex(),
            $salesChannel->getId(),
            [
                SalesChannelContextService::CUSTOMER_ID => $customer->getId(),
                SalesChannelContextService::BILLING_ADDRESS_ID => $customer->getDefaultBillingAddressId(),
                SalesChannelContextService::SHIPPING_ADDRESS_ID => $customer->getDefaultShippingAddressId(),
                SalesChannelContextService::DOMAIN_ID => $domain->getId(),
                SalesChannelContextService::LANGUAGE_ID => $domain->getLanguageId(),
            ],
        );
    }
}
