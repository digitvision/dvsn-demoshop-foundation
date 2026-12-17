<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lock;

use Dvsn\DemoshopFoundation\Service\Defaults\LockedSettings;

/**
 * which settings a visitor may not save: every key that begins like a locked one, compared without case as the
 * database does, and every key with a character beyond letters, digits, dot, hyphen and underscore
 */
class SettingGuardService implements SettingGuardServiceInterface
{
    public function lockedKeys(array $keys): array
    {
        return array_values(array_filter(
            $keys,
            fn (string $key): bool => $this->isLocked($key),
        ));
    }

    private function isLocked(string $key): bool
    {
        if (preg_match(LockedSettings::KEY_PATTERN, $key) !== 1) {
            return true;
        }

        foreach (LockedSettings::PREFIXES as $prefix) {
            if (str_starts_with(strtolower($key), strtolower($prefix))) {
                return true;
            }
        }

        return false;
    }
}
