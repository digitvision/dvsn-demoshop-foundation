<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Processor;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\Setup\Helper\AbstractProcessor;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\SystemConfig\SystemConfigDefinition;

/**
 * the settings in the system config: every update deletes the keys it is given, which earlier versions had and this one
 * has no more, for every sales channel; the uninstall deletes every key that starts with the name of the plugin, also
 * those shopware does not know from the config.xml.
 */
class SettingProcessor extends AbstractProcessor
{
    /**
     * @param list<string> $removedKeys
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly string $pluginName,
        protected readonly array $removedKeys,
    ) {
    }

    public function update(string $previousVersion, Context $context): void
    {
        if ($this->removedKeys === []) {
            return;
        }

        $this->connection->createQueryBuilder()
            ->delete(SystemConfigDefinition::ENTITY_NAME)
            ->where('configuration_key IN (:keys)')
            ->setParameter('keys', $this->removedKeys, ArrayParameterType::STRING)
            ->executeStatement();
    }

    public function uninstall(Context $context): void
    {
        $this->connection->createQueryBuilder()
            ->delete(SystemConfigDefinition::ENTITY_NAME)
            ->where('configuration_key LIKE :prefix')
            ->setParameter('prefix', $this->pluginName . '.%')
            ->executeStatement();
    }
}
