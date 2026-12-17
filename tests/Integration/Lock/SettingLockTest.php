<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Lock;

use Dvsn\DemoshopFoundation\Service\Lock\LockedException;
use Shopware\Core\Framework\Uuid\Uuid;

class SettingLockTest extends AdminApiTestCase
{
    public function testTheSettingsADemoShopKeepsAreRefused(): void
    {
        $salesChannel = (string) $this->value('SELECT LOWER(HEX(id)) FROM sales_channel LIMIT 1');

        foreach ([
            ['/api/_action/system-config/batch', ['null' => ['core.mailerSettings.disableDelivery' => false]]],
            ['/api/_action/system-config/batch', [$salesChannel => ['core.mailerSettings.host' => 'smtp.example.invalid']]],
            ['/api/_action/system-config/batch', ['null' => ['core.basicInformation.shopName' => 'x', 'core.store.apiUri' => 'https://x.invalid']]],
            ['/api/_action/system-config', ['core.mailerSettings.host' => 'smtp.example.invalid']],
            ['/api/_action/system-config', ['CORE.MAILERSETTINGS.DISABLEDELIVERY' => false]],
            ['/api/_action/system-config', ['core.mäilerSettings.disableDelivery' => false]],
            ['/api/_action/system-config', ['core.usageData.consentState' => 'accepted']],
        ] as [$path, $values]) {
            $this->assertLocked($this->api('POST', $path, $values), LockedException::SETTINGS, json_encode($values, \JSON_THROW_ON_ERROR));
        }

        $rows = $this->connection()->fetchAllAssociative(
            "SELECT configuration_key, configuration_value FROM system_config WHERE configuration_key = 'core.mailerSettings.disableDelivery' AND sales_channel_id IS NULL",
        );
        static::assertCount(1, $rows);
        static::assertSame('core.mailerSettings.disableDelivery', $rows[0]['configuration_key']);
        static::assertSame(['_value' => true], json_decode((string) $rows[0]['configuration_value'], true, 512, \JSON_THROW_ON_ERROR));
        static::assertSame('0', (string) $this->value("SELECT COUNT(*) FROM system_config WHERE configuration_key = 'core.mailerSettings.host'"));
    }

    public function testEveryOtherSettingIsSaved(): void
    {
        $before = $this->value("SELECT configuration_value FROM system_config WHERE configuration_key = 'core.basicInformation.shopName' AND sales_channel_id IS NULL");
        $name = 'Probe ' . Uuid::randomHex();

        $this->assertDone($this->api('POST', '/api/_action/system-config/batch', ['null' => ['core.basicInformation.shopName' => $name]]));
        static::assertStringContainsString($name, (string) $this->value("SELECT configuration_value FROM system_config WHERE configuration_key = 'core.basicInformation.shopName' AND sales_channel_id IS NULL"));

        $old = \is_string($before) ? json_decode($before, true, 512, \JSON_THROW_ON_ERROR)['_value'] ?? null : null;
        $this->assertDone($this->api('POST', '/api/_action/system-config', ['core.basicInformation.shopName' => $old]));
    }

    public function testSettingsAreNoDataForTheAdminApi(): void
    {
        $delivery = (string) $this->value("SELECT LOWER(HEX(id)) FROM system_config WHERE configuration_key = 'core.mailerSettings.disableDelivery' AND sales_channel_id IS NULL");
        $salesChannel = (string) $this->value('SELECT LOWER(HEX(id)) FROM sales_channel LIMIT 1');

        static::assertSame(403, $this->api('PATCH', '/api/system-config/' . $delivery, ['configurationValue' => false])->getStatusCode());
        static::assertSame(403, $this->api('POST', '/api/system-config', ['configurationKey' => 'core.mailerSettings.host', 'configurationValue' => 'x'])->getStatusCode());
        static::assertSame(403, $this->api('POST', '/api/_action/sync', [[
            'action' => 'upsert',
            'entity' => 'system_config',
            'payload' => [['id' => $delivery, 'configurationValue' => false]],
        ]])->getStatusCode());
        static::assertSame(403, $this->api('PATCH', '/api/sales-channel/' . $salesChannel, [
            'systemConfigs' => [['configurationKey' => 'core.mailerSettings.host', 'configurationValue' => 'nested.invalid']],
        ])->getStatusCode());
        static::assertSame(403, $this->api('DELETE', '/api/system-config/' . $delivery)->getStatusCode());
    }

    public function testTheSystemContextStillWritesSettingsAndPlugins(): void
    {
        $this->connection()->beginTransaction();

        $this->repository('system_config')->upsert([[
            'configurationKey' => 'core.mailerSettings.host',
            'configurationValue' => 'system.example.invalid',
        ]], $this->context());
        $this->repository('plugin')->update([[
            'id' => (string) $this->value("SELECT LOWER(HEX(id)) FROM plugin WHERE name = 'DvsnDemoshopFoundation'"),
            'upgradeVersion' => null,
        ]], $this->context());

        static::assertSame('1', (string) $this->value("SELECT COUNT(*) FROM system_config WHERE configuration_key = 'core.mailerSettings.host'"));
        $this->connection()->rollBack();
    }
}
