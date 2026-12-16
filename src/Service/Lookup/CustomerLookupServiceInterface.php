<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\Context;

interface CustomerLookupServiceInterface
{
    /**
     * the test customer of the demo shop
     */
    public function getDemoCustomer(Context $context): CustomerEntity;

    /**
     * a customer by id; an unknown id stops the caller
     */
    public function getById(string $customerId, Context $context): CustomerEntity;
}
