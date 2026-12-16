<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Helper;

/**
 * a value of the system config as it is stored for all sales channels, null when the shop never saved one, read
 * straight from the table, because the setup runs before shopware knows the settings of the plugin. the class holds the
 * connection.
 */
trait SystemConfigTrait
{
    protected function getSystemConfigValue(string $key): mixed
    {
        $value = $this->connection->fetchOne(
            'SELECT `configuration_value` FROM `system_config` WHERE `configuration_key` = :key AND `sales_channel_id` IS NULL',
            ['key' => $key]
        );
        $decoded = \is_string($value) ? json_decode($value, true) : null;

        return \is_array($decoded) ? ($decoded['_value'] ?? null) : null;
    }
}
