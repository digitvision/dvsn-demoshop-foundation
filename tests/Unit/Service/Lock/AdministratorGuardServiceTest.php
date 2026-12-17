<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Service\Lock;

use Dvsn\DemoshopFoundation\Service\Lock\AdministratorGuardService;
use Dvsn\DemoshopFoundation\Service\Lock\PayloadInspectorService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\IdSearchResult;

class AdministratorGuardServiceTest extends TestCase
{
    private const ADMIN = '0190f0d1a2b34c5d8e9f00112233aabb';

    private const OTHER = '0190f0d1a2b34c5d8e9f00112233cccc';

    /**
     * @return iterable<string, array{string|null, array<array-key, mixed>, bool}>
     */
    public static function writes(): iterable
    {
        yield 'own name, language, picture, time zone' => [
            self::ADMIN,
            ['id' => self::ADMIN, 'firstName' => 'A', 'lastName' => 'B', 'title' => 'Dr.', 'localeId' => self::OTHER, 'avatarId' => null, 'timeZone' => 'UTC'],
            false,
        ];
        yield 'nothing at all' => [self::ADMIN, [], false];
        yield 'own password' => [self::ADMIN, ['password' => 'x'], true];
        yield 'own login name' => [self::ADMIN, ['username' => 'x'], true];
        yield 'own email address' => [self::ADMIN, ['email' => 'x@example.invalid'], true];
        yield 'own switch active' => [self::ADMIN, ['active' => false], true];
        yield 'own switch administrator' => [self::ADMIN, ['admin' => false], true];
        yield 'own store token' => [self::ADMIN, ['storeToken' => 'x'], true];
        yield 'own association, the user of a child takes the ID of the parent' => [
            self::ADMIN,
            ['accessKeys' => [['user' => ['password' => 'x']]]],
            true,
        ];
        yield 'own field in other case' => [self::ADMIN, ['Password' => 'x'], true];
        yield 'own ID in upper case' => [strtoupper(self::ADMIN), ['password' => 'x'], true];
        yield 'another user, any field' => [self::OTHER, ['password' => 'x', 'username' => 'y', 'active' => false], false];
        yield 'a new record' => [null, ['username' => 'new', 'password' => 'x'], false];
        yield 'another record that reaches the administrator' => [
            self::OTHER,
            ['avatarMedia' => ['userId' => self::ADMIN, 'user' => ['password' => 'x']]],
            true,
        ];
        yield 'a new record that reaches the administrator' => [null, ['users' => [['id' => self::ADMIN]]], true];
        yield 'an import record of another entity that references the administrator' => [
            self::OTHER,
            ['createdById' => self::ADMIN],
            true,
        ];
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    #[DataProvider('writes')]
    public function testChangesAdministrator(?string $targetId, array $payload, bool $changes): void
    {
        static::assertSame(
            $changes,
            $this->service(self::ADMIN)->changesAdministrator($targetId, $payload, Context::createCLIContext()),
        );
    }

    public function testAShopWithoutTheLoginHasNothingToKeep(): void
    {
        $service = $this->service(null);

        static::assertFalse($service->changesAdministrator(self::ADMIN, ['password' => 'x'], Context::createCLIContext()));
        static::assertFalse($service->isAdministrator(self::ADMIN, Context::createCLIContext()));
    }

    public function testIsAdministrator(): void
    {
        $service = $this->service(self::ADMIN);

        static::assertTrue($service->isAdministrator(self::ADMIN, Context::createCLIContext()));
        static::assertTrue($service->isAdministrator(strtoupper(self::ADMIN), Context::createCLIContext()));
        static::assertFalse($service->isAdministrator(self::OTHER, Context::createCLIContext()));
    }

    public function testTheLoginIsFoundByItsName(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository
            ->expects(static::once())
            ->method('searchIds')
            ->with(static::callback(static fn (Criteria $criteria): bool => $criteria->getFilters() == [new EqualsFilter('username', 'admin')]))
            ->willReturnCallback(static fn (Criteria $criteria, Context $context): IdSearchResult => new IdSearchResult(0, [], $criteria, $context));

        (new AdministratorGuardService($repository, new PayloadInspectorService()))->isAdministrator(self::ADMIN, Context::createCLIContext());
    }

    private function service(?string $administratorId): AdministratorGuardService
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository
            ->method('searchIds')
            ->willReturnCallback(static fn (Criteria $criteria, Context $context): IdSearchResult => new IdSearchResult(
                $administratorId === null ? 0 : 1,
                $administratorId === null ? [] : [['primaryKey' => $administratorId, 'data' => []]],
                $criteria,
                $context,
            ));

        return new AdministratorGuardService($repository, new PayloadInspectorService());
    }
}
