<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Service\Random;

use Dvsn\DemoshopFoundation\Service\Random\RandomSelectorService;
use PHPUnit\Framework\TestCase;

/**
 * chance through mt_rand: the same seed gives the same picks
 */
class RandomSelectorServiceTest extends TestCase
{
    private const IDS = ['a', 'b', 'c', 'd', 'e', 'f', 'g'];

    public function testTheSameSeedPicksTheSameIdsInTheSameOrder(): void
    {
        $selector = new RandomSelectorService();

        mt_srand(20241216);
        $first = $selector->pickIds(self::IDS, 4);
        $firstIndex = $selector->pickIndex(100);
        mt_srand(20241216);
        $second = $selector->pickIds(self::IDS, 4);
        $secondIndex = $selector->pickIndex(100);

        static::assertSame($first, $second);
        static::assertSame($firstIndex, $secondIndex);
    }

    public function testAnotherSeedPicksOtherwise(): void
    {
        $selector = new RandomSelectorService();

        mt_srand(1);
        $first = $selector->pickIds(self::IDS, 7);
        mt_srand(2);
        $second = $selector->pickIds(self::IDS, 7);

        static::assertNotSame($first, $second);
    }

    public function testThePicksAreDifferentIdsOfTheList(): void
    {
        $picked = (new RandomSelectorService())->pickIds(self::IDS, 5);

        static::assertCount(5, $picked);
        static::assertCount(5, array_unique($picked));
        static::assertSame([], array_diff($picked, self::IDS));
        static::assertSame([], (new RandomSelectorService())->pickIds(self::IDS, 0));
    }

    public function testAnIndexStaysInsideTheCount(): void
    {
        $selector = new RandomSelectorService();

        for ($round = 0; $round < 200; ++$round) {
            $index = $selector->pickIndex(3);
            static::assertGreaterThanOrEqual(0, $index);
            static::assertLessThanOrEqual(2, $index);
        }
    }

    public function testMoreThanTheListHoldsStopsTheCaller(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new RandomSelectorService())->pickIds(['a', 'b'], 3);
    }

    public function testNothingToPickFromStopsTheCaller(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new RandomSelectorService())->pickIndex(0);
    }

    public function testANumberFollowsTheSeedAndStaysInItsRange(): void
    {
        $selector = new RandomSelectorService();

        mt_srand(3);
        $first = [$selector->pickNumber(5, 150), $selector->pickNumber(10000, 95000)];
        mt_srand(3);
        $second = [mt_rand(5, 150), mt_rand(10000, 95000)];

        static::assertSame($second, $first);
        static::assertSame(7, $selector->pickNumber(7, 7));
    }

    public function testANumberNeedsARange(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new RandomSelectorService())->pickNumber(2, 1);
    }
}
