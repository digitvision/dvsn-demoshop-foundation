/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */

// extensions a visitor of a demo shop cannot configure: the security plugin of shopware stays as it is, always active
export const LOCKED_EXTENSIONS = [
    'SwagPlatformSecurity',
];
