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
 * the settings a demo shop keeps, by the beginning of their key: mail transport, connection to the shopware account,
 * shopware updates, usage data, first run wizard, shopware services, the identity of the shop for apps and the
 * security plugin of shopware. the administration hides their pages, the routes that save settings refuse them.
 */
class LockedSettings
{
    public const PREFIXES = [
        'core.mailerSettings.',
        'core.store.',
        'core.update.',
        'core.usageData.',
        'core.frw.',
        'core.services.',
        'core.app.',
        'SwagPlatformSecurity.',
    ];

    /**
     * the characters of a key. the database compares keys without case and accents, so "CORE.mäilerSettings.host" is
     * "core.mailerSettings.host" there; a key with any other character is refused.
     */
    public const KEY_PATTERN = '/^[A-Za-z0-9._-]+$/';
}
