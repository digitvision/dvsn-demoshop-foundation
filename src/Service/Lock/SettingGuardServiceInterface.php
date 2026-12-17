<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lock;

interface SettingGuardServiceInterface
{
    /**
     * the keys of the given ones that a demo shop keeps
     *
     * @param list<string> $keys
     *
     * @return list<string>
     */
    public function lockedKeys(array $keys): array;
}
