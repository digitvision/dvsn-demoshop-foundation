<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Helper;

use Shopware\Core\Framework\Uuid\Uuid;

/**
 * rows of the database for the classes of the setup that hold the connection: whether a row is there, by its id or by
 * the id in a column like the document type of a document, and deleting rows by the id in a column, in the order given,
 * so a row goes before the rows it references.
 */
trait DatabaseTrait
{
    protected function exists(string $table, string $id): bool
    {
        return $this->connection->createQueryBuilder()
            ->select('1')
            ->from($this->quote($table))
            ->where('id = :id')
            ->setParameter('id', Uuid::fromHexToBytes($id))
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne() !== false;
    }

    protected function hasRows(string $table, string $column, string $id): bool
    {
        return $this->connection->createQueryBuilder()
            ->select('1')
            ->from($this->quote($table))
            ->where($this->quote($column) . ' = :id')
            ->setParameter('id', Uuid::fromHexToBytes($id))
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne() !== false;
    }

    /**
     * @param list<array{string, string, string}> $rows table, column and id
     */
    protected function deleteRows(array $rows): void
    {
        foreach ($rows as [$table, $column, $id]) {
            $this->connection->createQueryBuilder()
                ->delete($this->quote($table))
                ->where($this->quote($column) . ' = :id')
                ->setParameter('id', Uuid::fromHexToBytes($id))
                ->executeStatement();
        }
    }

    protected function quote(string $identifier): string
    {
        return $this->connection->getDatabasePlatform()->quoteSingleIdentifier($identifier);
    }
}
