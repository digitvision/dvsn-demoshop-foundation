<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Lock;

use Shopware\Core\Framework\Uuid\Uuid;

class ImportLockTest extends AdminApiTestCase
{
    public function testAnImportedRowThatReachesTheLoginFailsAndTheOthersGoOn(): void
    {
        $admin = $this->administratorId();
        $user = Uuid::randomHex();
        $profile = Uuid::randomHex();
        $locale = (string) $this->value("SELECT LOWER(HEX(locale_id)) FROM user WHERE username = 'admin'");

        $this->assertDone($this->api('POST', '/api/user', [
            'id' => $user,
            'username' => 'probe-' . $user,
            'password' => 'probe-12345678',
            'firstName' => 'Probe',
            'lastName' => 'Before',
            'email' => $user . '@example.invalid',
            'localeId' => $locale,
        ], true));
        $this->assertDone($this->api('POST', '/api/import-export-profile', [
            'id' => $profile,
            'label' => 'Probe users',
            'technicalName' => 'probe_users_' . $profile,
            'sourceEntity' => 'user',
            'fileType' => 'text/csv',
            'delimiter' => ';',
            'enclosure' => '"',
            'type' => 'import',
            'mapping' => [
                ['key' => 'id', 'mappedKey' => 'id'],
                ['key' => 'username', 'mappedKey' => 'username'],
                ['key' => 'lastName', 'mappedKey' => 'last_name'],
                ['key' => 'active', 'mappedKey' => 'active'],
            ],
        ]));

        $file = sys_get_temp_dir() . '/dvsn-lock-users.csv';
        file_put_contents($file, "id;username;last_name;active\n"
            . $user . ';probe-' . $user . ";After;1\n"
            . $admin . ";gone;Gone;0\n");
        $prepared = json_decode((string) $this->api('POST', '/api/_action/import-export/prepare', null, false, ['multipart' => [
            ['name' => 'profileId', 'contents' => $profile],
            ['name' => 'expireDate', 'contents' => date('Y-m-d', strtotime('+1 day'))],
            ['name' => 'file', 'contents' => fopen($file, 'r'), 'filename' => 'users.csv', 'headers' => ['Content-Type' => 'text/csv']],
        ]])->getBody(), true, 512, \JSON_THROW_ON_ERROR);
        static::assertIsArray($prepared);
        $log = (string) ($prepared['log']['id'] ?? '');
        $this->assertDone($this->api('POST', '/api/_action/import-export/process', ['logId' => $log]));

        for ($second = 0; $second < 90 && $this->value("SELECT state FROM import_export_log WHERE id = UNHEX('" . $log . "')") === 'progress'; ++$second) {
            sleep(1);
        }

        static::assertSame('After', $this->value("SELECT last_name FROM user WHERE id = UNHEX('" . $user . "')"));
        static::assertSame(['admin', '1'], array_map(strval(...), array_values((array) $this->connection()->fetchAssociative(
            "SELECT username, active FROM user WHERE id = UNHEX('" . $admin . "')",
        ))));
        static::assertStringContainsString('"otherError":1', (string) $this->value("SELECT result FROM import_export_log WHERE id = UNHEX('" . $log . "')"));

        $this->assertDone($this->api('DELETE', '/api/user/' . $user, null, true));
    }
}
