<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Random;

interface RandomSelectorServiceInterface
{
    /**
     * a position between 0 and count - 1
     */
    public function pickIndex(int $count): int;

    /**
     * a number between min and max, both included
     */
    public function pickNumber(int $min, int $max): int;

    /**
     * the given number of different ids, in the order they were drawn
     *
     * @param list<string> $ids
     *
     * @return list<string>
     */
    public function pickIds(array $ids, int $quantity): array;
}
