<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration;

use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\Service\BaseService;
use Dvsn\DemoshopFoundation\Service\OrderService;
use Dvsn\DemoshopFoundation\Service\VariantService;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * a test against the shop it runs in. every test runs in a transaction that is rolled back, so what it writes is gone
 * afterwards and the data of the seed script stays as it is.
 */
abstract class IntegrationTestCase extends TestCase
{
    private static ?KernelInterface $kernel = null;

    public static function useKernel(KernelInterface $kernel): void
    {
        self::$kernel = $kernel;
    }

    protected function setUp(): void
    {
        $this->connection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection()->rollBack();
    }

    protected function container(): ContainerInterface
    {
        return (self::$kernel ?? throw new \RuntimeException('the kernel is not booted'))->getContainer();
    }

    protected function connection(): Connection
    {
        /** @var Connection $connection */
        $connection = $this->container()->get(Connection::class);

        return $connection;
    }

    protected function context(): Context
    {
        return Context::createCLIContext();
    }

    /**
     * @return EntityRepository<EntityCollection<Entity>>
     */
    protected function repository(string $entity): EntityRepository
    {
        /** @var EntityRepository<EntityCollection<Entity>> $repository */
        $repository = $this->container()->get($entity . '.repository');

        return $repository;
    }

    protected function baseService(): BaseService
    {
        /** @var BaseService $service */
        $service = $this->container()->get('Dvsn\DemoshopFoundation\Service\BaseService');

        return $service;
    }

    protected function orderService(): OrderService
    {
        /** @var OrderService $service */
        $service = $this->container()->get('Dvsn\DemoshopFoundation\Service\OrderService');

        return $service;
    }

    protected function variantService(): VariantService
    {
        /** @var VariantService $service */
        $service = $this->container()->get('Dvsn\DemoshopFoundation\Service\VariantService');

        return $service;
    }

    /**
     * one value of the database, the id columns as lower hex
     */
    protected function fetchOne(string $query, mixed ...$parameters): mixed
    {
        return $this->connection()->fetchOne($query, $parameters);
    }
}
