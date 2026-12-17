<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Service\Lock;

use Dvsn\DemoshopFoundation\Service\Lock\SettingGuardService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SettingGuardServiceTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function lockedKeys(): iterable
    {
        yield 'mail delivery' => ['core.mailerSettings.disableDelivery'];
        yield 'mail server' => ['core.mailerSettings.host'];
        yield 'shopware account' => ['core.store.shopSecret'];
        yield 'update channel' => ['core.update.channel'];
        yield 'usage data' => ['core.usageData.consentState'];
        yield 'first run wizard' => ['core.frw.completedAt'];
        yield 'services' => ['core.services.disabled'];
        yield 'shop ID of the apps' => ['core.app.shopIdV2'];
        yield 'security plugin' => ['SwagPlatformSecurity.config.allowUnencryptedWebhookTraffic'];
        yield 'other case' => ['CORE.MAILERSETTINGS.DISABLEDELIVERY'];
        yield 'accent, the same key for the database' => ['core.mäilerSettings.disableDelivery'];
        yield 'long s, the same key for the database' => ['core.mailerſettings.host'];
        yield 'trailing space, the same key for the database' => ['core.mailerSettings.host '];
        yield 'leading space' => [' core.mailerSettings.host'];
        yield 'control character' => ["core.mailer\x01Settings.host"];
        yield 'empty' => [''];
    }

    #[DataProvider('lockedKeys')]
    public function testTheKeyIsLocked(string $key): void
    {
        static::assertSame([$key], (new SettingGuardService())->lockedKeys([$key]));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function freeKeys(): iterable
    {
        yield 'shop name' => ['core.basicInformation.shopName'];
        yield 'listing' => ['core.listing.productsPerPage'];
        yield 'plugin' => ['DvsnBundle.config.badgeColor'];
        yield 'hyphen and underscore' => ['SwagApp.config.some-key_2'];
        yield 'a key that only resembles a locked one' => ['core.mailer.something'];
        yield 'prefix without its dot' => ['core.mailerSettings'];
    }

    #[DataProvider('freeKeys')]
    public function testTheKeyIsFree(string $key): void
    {
        static::assertSame([], (new SettingGuardService())->lockedKeys([$key]));
    }

    public function testOnlyTheLockedKeysComeBackInTheirOrder(): void
    {
        $keys = [
            'core.basicInformation.shopName',
            'core.update.code',
            'DvsnBundle.config.badgeColor',
            'core.mailerSettings.port',
        ];

        static::assertSame(
            ['core.update.code', 'core.mailerSettings.port'],
            (new SettingGuardService())->lockedKeys($keys),
        );
    }

    public function testNoKeysNothingLocked(): void
    {
        static::assertSame([], (new SettingGuardService())->lockedKeys([]));
    }
}
