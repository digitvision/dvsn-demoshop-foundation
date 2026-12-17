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
 * the login of the administration that every visitor of a demo shop uses. shopware fills it in on the login page when
 * the shop runs in the development environment.
 */
class DemoAdministrator
{
    public const USERNAME = 'admin';

    /**
     * what a visitor may change on this user: name, language, picture and time zone. login name, password, email
     * address, the switches "active" and "administrator" and every association stay, so the next visitor gets in.
     */
    public const CHANGEABLE_FIELDS = [
        'id',
        'firstName',
        'lastName',
        'title',
        'localeId',
        'avatarId',
        'timeZone',
    ];
}
