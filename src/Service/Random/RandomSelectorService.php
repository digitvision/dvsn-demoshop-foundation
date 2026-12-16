<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Random;

/**
 * the one place the plugin draws chance: through mt_rand, so a seed script that calls mt_srand() gets the same draws on
 * every run. the lists it draws from have to be sorted by something that is the same on every run.
 */
class RandomSelectorService implements RandomSelectorServiceInterface
{
    public function pickIndex(int $count): int
    {
        if ($count < 1) {
            throw new \InvalidArgumentException('there is nothing to pick from');
        }

        return mt_rand(0, $count - 1);
    }

    public function pickNumber(int $min, int $max): int
    {
        if ($min > $max) {
            throw new \InvalidArgumentException('there is no number between ' . $min . ' and ' . $max);
        }

        return mt_rand($min, $max);
    }

    public function pickIds(array $ids, int $quantity): array
    {
        $count = \count($ids);
        if ($quantity < 0 || $quantity > $count) {
            throw new \InvalidArgumentException('cannot pick ' . $quantity . ' of ' . $count);
        }

        // the first steps of a fisher-yates shuffle: each step swaps a random one of the rest to the front
        for ($index = 0; $index < $quantity; ++$index) {
            $other = mt_rand($index, $count - 1);
            [$ids[$index], $ids[$other]] = [$ids[$other], $ids[$index]];
        }

        return \array_slice($ids, 0, $quantity);
    }
}
