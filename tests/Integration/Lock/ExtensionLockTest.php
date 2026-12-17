<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Lock;

class ExtensionLockTest extends AdminApiTestCase
{
    private const SHOPWARE_REFUSES = 'FRAMEWORK__EXTENSION_RUNTIME_EXTENSION_MANAGEMENT_NOT_ALLOWED';

    public function testShopwareItselfRefusesToManageExtensions(): void
    {
        $archive = sys_get_temp_dir() . '/dvsn-lock-probe.zip';
        file_put_contents($archive, 'not an extension');

        $this->assertLocked(
            $this->api('POST', '/api/_action/extension/upload', null, false, [
                'multipart' => [['name' => 'file', 'contents' => fopen($archive, 'r'), 'filename' => 'DvsnProbe.zip']],
            ]),
            self::SHOPWARE_REFUSES,
            'upload',
        );
        foreach ([
            ['POST', 'install'],
            ['POST', 'uninstall'],
            ['POST', 'remove'],
            ['PUT', 'activate'],
            ['PUT', 'deactivate'],
            ['POST', 'update'],
        ] as [$method, $action]) {
            $this->assertLocked(
                $this->api($method, '/api/_action/extension/' . $action . '/plugin/DvsnDemoshopFoundation', []),
                self::SHOPWARE_REFUSES,
                $action,
            );
        }
        $this->assertLocked($this->api('POST', '/api/_action/extension/download/DvsnProbe'), self::SHOPWARE_REFUSES, 'download');

        static::assertSame('1', (string) $this->value("SELECT active FROM plugin WHERE name = 'DvsnDemoshopFoundation'"));
    }

    public function testTheAdministrationKnowsTheExtensionsComeWithTheDeployment(): void
    {
        $config = json_decode((string) $this->api('GET', '/api/_info/config')->getBody(), true, 512, \JSON_THROW_ON_ERROR);

        static::assertIsArray($config);
        static::assertTrue($config['settings']['disableExtensionManagement'] ?? null);
    }

    public function testNoWayThroughTheDataSwitchesAPluginOff(): void
    {
        $foundation = (string) $this->value("SELECT LOWER(HEX(id)) FROM plugin WHERE name = 'DvsnDemoshopFoundation'");
        $paymentMethod = (string) $this->value('SELECT LOWER(HEX(id)) FROM payment_method LIMIT 1');

        static::assertSame(403, $this->api('PATCH', '/api/plugin/' . $foundation, ['active' => false])->getStatusCode());
        static::assertSame(403, $this->api('POST', '/api/_action/sync', [[
            'action' => 'upsert',
            'entity' => 'plugin',
            'payload' => [['id' => $foundation, 'active' => false]],
        ]])->getStatusCode());
        static::assertSame(403, $this->api('PATCH', '/api/payment-method/' . $paymentMethod, [
            'plugin' => ['id' => $foundation, 'active' => false],
        ])->getStatusCode());
        static::assertSame(403, $this->api('DELETE', '/api/plugin/' . $foundation)->getStatusCode());

        static::assertSame('1', (string) $this->value("SELECT active FROM plugin WHERE name = 'DvsnDemoshopFoundation'"));
    }

    public function testNoAppWebhookOrIntegrationComesIn(): void
    {
        static::assertSame(403, $this->api('POST', '/api/app', [
            'name' => 'Probe',
            'path' => 'probe',
            'version' => '1.0.0',
            'label' => 'Probe',
            'active' => true,
        ])->getStatusCode());
        static::assertSame(403, $this->api('POST', '/api/webhook', [
            'name' => 'probe',
            'eventName' => 'product.written',
            'url' => 'https://example.invalid/hook',
        ])->getStatusCode());
        static::assertSame(403, $this->api('POST', '/api/_action/sync', [[
            'action' => 'upsert',
            'entity' => 'integration',
            'payload' => [['label' => 'Probe', 'accessKey' => 'SWIAPROBEPROBEPROBEPROBEPR', 'secretAccessKey' => str_repeat('p', 52)]],
        ]])->getStatusCode());

        static::assertSame('0', (string) $this->value("SELECT COUNT(*) FROM app WHERE name = 'Probe'"));
        static::assertSame('0', (string) $this->value("SELECT COUNT(*) FROM webhook WHERE name = 'probe'"));
        static::assertSame('0', (string) $this->value("SELECT COUNT(*) FROM integration WHERE label = 'Probe'"));
    }
}
