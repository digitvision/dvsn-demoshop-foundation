<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Helper;

use Dvsn\DemoshopFoundation\Setup\Update;

/**
 * which entries of a data holder a way brings: every entry names in since the version it came with. install() brings the
 * entries of the first version, since Update::INSTALLATION; update() brings the entries of a later version when the shop
 * had an earlier one. the key since is taken out, so the entry goes to shopware as it is.
 */
trait DeliveryTrait
{
    /**
     * @template T of array<string, mixed>
     *
     * @param list<T> $entries
     *
     * @return list<T>
     */
    protected function getFirstVersion(array $entries): array
    {
        return $this->withoutSince(array_values(array_filter($entries, static fn (array $entry): bool => $entry['since'] === Update::INSTALLATION)));
    }

    /**
     * @template T of array<string, mixed>
     *
     * @param list<T> $entries
     *
     * @return list<T>
     */
    protected function getDeliveredAfter(array $entries, string $previousVersion): array
    {
        return $this->withoutSince(array_values(array_filter($entries, static fn (array $entry): bool => version_compare($previousVersion, $entry['since'], '<'))));
    }

    /**
     * @template T of array<string, mixed>
     *
     * @param list<T> $entries
     *
     * @return list<T>
     */
    private function withoutSince(array $entries): array
    {
        return array_map(static function (array $entry): array {
            unset($entry['since']);

            return $entry;
        }, $entries);
    }
}
