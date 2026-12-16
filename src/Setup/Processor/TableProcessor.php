<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Processor;

use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\Setup\Helper\AbstractProcessor;
use Dvsn\DemoshopFoundation\Setup\Helper\DatabaseTrait;
use Shopware\Core\Framework\Context;

/**
 * the tables of the plugin it is given, which the migrations create and change; the uninstall drops them with one
 * statement per table in the order given, with the checks of the foreign keys on, so a table that cannot go stops the
 * uninstall with its name.
 */
class TableProcessor extends AbstractProcessor
{
    use DatabaseTrait;

    /**
     * @param list<string> $tables
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly array $tables,
    ) {
    }

    public function uninstall(Context $context): void
    {
        foreach ($this->tables as $table) {
            $this->connection->executeStatement('DROP TABLE IF EXISTS ' . $this->quote($table));
        }
    }
}
