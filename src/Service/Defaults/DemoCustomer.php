<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Defaults;

/**
 * the test customer of every demo shop: the login of the storefront is filled with his address, and the seed scripts
 * order for him when they name no customer
 */
class DemoCustomer
{
    /**
     * address and password of the login
     */
    public const EMAIL = 'max@mustermann.de';

    public const NUMBER = '9999';

    public const FIRST_NAME = 'Max';

    public const LAST_NAME = 'Mustermann';

    public const STREET = 'Willy-Brandt-Straße 1';

    public const ZIPCODE = '10557';

    public const CITY = 'Berlin';

    /**
     * bcrypt of the email address, which is the password the login page fills in
     */
    public const PASSWORD_HASH = '$2y$10$9rjt2sVaF8iv8kXAdS1mZ.NAxSUHyUexE0xfi6p8/DJToLl1i7dF2';
}
