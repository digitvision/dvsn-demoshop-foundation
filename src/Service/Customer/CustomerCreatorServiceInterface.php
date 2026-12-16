<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Customer;

use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\Context;

interface CustomerCreatorServiceInterface
{
    /**
     * a private customer with a random german name and address; with a sales channel the customer is bound to it,
     * without one the customer belongs to the storefront and may sign in everywhere
     */
    public function create(?string $salesChannelId, Context $context): CustomerEntity;
}
