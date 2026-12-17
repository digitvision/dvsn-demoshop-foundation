<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Service\Lock;

use Dvsn\DemoshopFoundation\Service\Lock\PayloadInspectorService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PayloadInspectorServiceTest extends TestCase
{
    private const ID = '0190f0d1a2b34c5d8e9f00112233aabb';

    /**
     * @return iterable<string, array{array<array-key, mixed>, bool}>
     */
    public static function payloads(): iterable
    {
        yield 'nothing' => [[], false];
        yield 'plain values' => [['name' => 'Role', 'active' => true, 'position' => 3, 'note' => null], false];
        yield 'list of plain values, like privileges' => [['privileges' => ['product:read', 'product:update']], false];
        yield 'empty list' => [['users' => []], false];
        yield 'an object' => [['avatarMedia' => ['id' => self::ID]], true];
        yield 'a list of objects' => [['users' => [['id' => self::ID]]], true];
        yield 'an object deep inside a list' => [['privileges' => ['product:read', ['id' => self::ID]]], true];
        yield 'a map of plain values' => [['customFields' => ['color' => 'red']], true];
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    #[DataProvider('payloads')]
    public function testNestedWrite(array $payload, bool $nested): void
    {
        static::assertSame($nested, (new PayloadInspectorService())->containsNestedWrite($payload));
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, bool}>
     */
    public static function places(): iterable
    {
        yield 'nowhere' => [['name' => 'x', 'users' => [['id' => 'ffffffffffffffffffffffffffffffff']]], false];
        yield 'top level value' => [['userId' => self::ID], true];
        yield 'deep value' => [['media' => [['user' => ['id' => self::ID, 'password' => 'x']]]], true];
        yield 'upper case' => [['userId' => strtoupper(self::ID)], true];
        yield 'as a key' => [['users' => [self::ID => ['password' => 'x']]], true];
        yield 'inside a longer text' => [['note' => 'see ' . self::ID], false];
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    #[DataProvider('places')]
    public function testContainsId(array $payload, bool $found): void
    {
        static::assertSame($found, (new PayloadInspectorService())->containsId($payload, self::ID));
    }
}
