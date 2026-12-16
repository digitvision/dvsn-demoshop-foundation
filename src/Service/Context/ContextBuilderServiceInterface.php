<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Context;

use Shopware\Core\Framework\Context;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

interface ContextBuilderServiceInterface
{
    /**
     * the context of a signed in customer in a sales channel: on its first domain by address, in the language of that
     * domain. without customer it is the test customer, without sales channel the storefront.
     */
    public function build(?string $customerId, ?string $salesChannelId, Context $context): SalesChannelContext;
}
