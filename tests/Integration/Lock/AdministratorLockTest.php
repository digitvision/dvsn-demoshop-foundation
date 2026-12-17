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

class AdministratorLockTest extends AdminApiTestCase
{
    public function testTheLoginStaysUsable(): void
    {
        $admin = $this->administratorId();
        $media = (string) $this->value('SELECT LOWER(HEX(id)) FROM media LIMIT 1');

        foreach ([
            ['PATCH', '/api/user/' . $admin, ['password' => 'changed-12345']],
            ['PATCH', '/api/user/' . $admin, ['username' => 'gone']],
            ['PATCH', '/api/user/' . $admin, ['email' => 'gone@example.invalid']],
            ['PATCH', '/api/user/' . $admin, ['active' => false]],
            ['PATCH', '/api/user/' . $admin, ['admin' => false]],
            ['PATCH', '/api/user/' . $admin, ['accessKeys' => [[
                'accessKey' => 'SWUAPROBEPROBEPROBEPROBEPR',
                'secretAccessKey' => str_repeat('p', 52),
                'user' => ['password' => 'changed-12345'],
            ]]]],
            ['POST', '/api/user', ['id' => $admin, 'password' => 'changed-12345']],
            ['DELETE', '/api/user/' . $admin, null],
            ['PATCH', '/api/_info/me', ['username' => 'gone']],
            ['PATCH', '/api/_info/me', ['password' => 'changed-12345']],
            ['PATCH', '/api/user/' . Uuid::randomHex(), ['avatarMedia' => ['id' => $media, 'userId' => $admin, 'user' => ['password' => 'x']]]],
        ] as [$method, $path, $payload]) {
            $this->assertLocked($this->api($method, $path, $payload, true), LockedException::ADMINISTRATOR, $method . ' ' . $path);
        }

        static::assertSame(200, $this->signInStatus('shopware'));
        static::assertSame('admin', $this->value("SELECT username FROM user WHERE id = UNHEX('" . $admin . "')"));
    }

    public function testTheSystemContextRoutesSaveNoNestedData(): void
    {
        $admin = $this->administratorId();
        $media = (string) $this->value('SELECT LOWER(HEX(id)) FROM media LIMIT 1');
        $paymentMethod = (string) $this->value('SELECT LOWER(HEX(id)) FROM payment_method LIMIT 1');
        $foundation = (string) $this->value("SELECT LOWER(HEX(id)) FROM plugin WHERE name = 'DvsnDemoshopFoundation'");

        $this->assertLocked($this->api('PATCH', '/api/_info/me', ['avatarMedia' => [
            'id' => $media,
            'paymentMethods' => [['id' => $paymentMethod, 'plugin' => ['id' => $foundation, 'active' => false]]],
        ]], true), LockedException::NESTED_WRITE);
        $this->assertLocked($this->api('POST', '/api/acl-role', [
            'name' => 'Probe',
            'privileges' => [],
            'users' => [['id' => $admin, 'username' => 'gone']],
        ], true), LockedException::NESTED_WRITE);
        $this->assertLocked($this->api('PATCH', '/api/acl-role/' . Uuid::randomHex(), [
            'app' => ['name' => 'Probe'],
        ], true), LockedException::NESTED_WRITE);

        static::assertSame('1', (string) $this->value("SELECT active FROM plugin WHERE name = 'DvsnDemoshopFoundation'"));
    }

    public function testTheNameOfTheLoginStaysFree(): void
    {
        $admin = $this->administratorId();
        $before = (string) $this->value("SELECT last_name FROM user WHERE id = UNHEX('" . $admin . "')");

        $this->assertDone($this->api('PATCH', '/api/user/' . $admin, ['lastName' => 'Probe'], true));
        $this->assertDone($this->api('PATCH', '/api/_info/me', ['firstName' => 'Probe'], true));
        static::assertSame('Probe', $this->value("SELECT last_name FROM user WHERE id = UNHEX('" . $admin . "')"));

        $this->assertDone($this->api('PATCH', '/api/user/' . $admin, ['lastName' => $before], true));
    }

    public function testOtherUsersAndRolesStayFree(): void
    {
        $user = Uuid::randomHex();
        $role = Uuid::randomHex();
        $locale = (string) $this->value("SELECT LOWER(HEX(locale_id)) FROM user WHERE username = 'admin'");

        $this->assertDone($this->api('POST', '/api/acl-role', ['id' => $role, 'name' => 'Probe ' . $role, 'privileges' => ['product:read']], true));
        $this->assertDone($this->api('PATCH', '/api/acl-role/' . $role, ['privileges' => ['product:read', 'product:update']], true));
        $this->assertDone($this->api('POST', '/api/user', [
            'id' => $user,
            'username' => 'probe-' . $user,
            'password' => 'probe-12345678',
            'firstName' => 'Probe',
            'lastName' => 'Probe',
            'email' => $user . '@example.invalid',
            'localeId' => $locale,
            'admin' => true,
        ], true));
        $this->assertDone($this->api('PATCH', '/api/user/' . $user, ['password' => 'probe-87654321', 'active' => false, 'aclRoles' => [['id' => $role]]], true));
        $this->assertDone($this->api('DELETE', '/api/user/' . $user, null, true));
        $this->assertDone($this->api('DELETE', '/api/acl-role/' . $role, null, true));

        static::assertSame('0', (string) $this->value("SELECT COUNT(*) FROM user WHERE id = UNHEX('" . $user . "')"));
    }
}
