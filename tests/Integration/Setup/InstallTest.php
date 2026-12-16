<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Setup;

use Dvsn\DemoshopFoundation\Tests\Integration\IntegrationTestCase;
use Shopware\Core\Defaults;

/**
 * what the installation made of the fresh shop the tests run in
 */
class InstallTest extends IntegrationTestCase
{
    public function testMailDeliveryIsOff(): void
    {
        static::assertSame('{"_value": true}', str_replace('":', '": ', (string) $this->fetchOne("SELECT configuration_value FROM system_config WHERE configuration_key = 'core.mailerSettings.disableDelivery'")));
    }

    public function testTheFooterOfTheStorefrontIsTheLegalCatalogue(): void
    {
        $footer = $this->fetchOne('SELECT LOWER(HEX(footer_category_id)) FROM sales_channel WHERE type_id = UNHEX(?)', Defaults::SALES_CHANNEL_TYPE_STOREFRONT);
        $languages = $this->baseService()->getLanguages();

        static::assertSame('Katalog #2', $this->categoryName($footer, $languages['de']));
        static::assertSame('Catalogue #2', $this->categoryName($footer, $languages['en']));
        static::assertNull($this->fetchOne('SELECT parent_id FROM category WHERE id = UNHEX(?)', $footer));
        $folder = $this->fetchOne('SELECT LOWER(HEX(id)) FROM category WHERE parent_id = UNHEX(?)', $footer);
        static::assertSame('folder', $this->fetchOne('SELECT type FROM category WHERE id = UNHEX(?)', $folder));
        static::assertSame('Rechtliche Hinweise', $this->categoryName($folder, $languages['de']));
        $links = $this->connection()->fetchAllAssociative(
            'SELECT t.name, t.external_link, LOWER(HEX(t.language_id)) AS language FROM category c
             INNER JOIN category_translation t ON t.category_id = c.id
             WHERE c.parent_id = UNHEX(?) ORDER BY t.name',
            [$folder],
        );
        $byLanguage = [];
        foreach ($links as $link) {
            $byLanguage[$link['language'] === $languages['de'] ? 'de' : 'en'][$link['name']] = $link['external_link'];
        }
        static::assertSame(['Datenschutz' => '/datenschutz', 'Impressum' => '/impressum'], $byLanguage['de']);
        static::assertSame(['Imprint' => '/en/imprint', 'Privacy policy' => '/en/privacy-policy'], $byLanguage['en']);
    }

    public function testTheStorefrontHasAGermanAndAnEnglishDomain(): void
    {
        $salesChannel = $this->baseService()->getDefaultSalesChannel();
        $languages = $this->baseService()->getLanguages();
        $domains = $this->connection()->fetchAllKeyValue('SELECT LOWER(HEX(language_id)), url FROM sales_channel_domain WHERE sales_channel_id = UNHEX(?)', [$salesChannel->getId()]);

        static::assertCount(2, $domains);
        static::assertSame($domains[$languages['de']] . '/en', $domains[$languages['en']]);
        static::assertSame(2, (int) $this->fetchOne('SELECT COUNT(*) FROM sales_channel_language WHERE sales_channel_id = UNHEX(?) AND language_id IN (UNHEX(?), UNHEX(?))', $salesChannel->getId(), $languages['de'], $languages['en']));
    }

    public function testEveryAdministratorWorksInGerman(): void
    {
        static::assertSame([], $this->connection()->fetchFirstColumn("SELECT u.username FROM `user` u INNER JOIN locale l ON l.id = u.locale_id WHERE l.code <> 'de-DE'"));
    }

    public function testTheTestCustomerSignsInWithHisAddress(): void
    {
        $customer = $this->connection()->fetchAssociative("SELECT customer_number, first_name, last_name, password, active FROM customer WHERE email = 'max@mustermann.de'");

        static::assertIsArray($customer);
        static::assertSame('9999', $customer['customer_number']);
        static::assertSame('Max', $customer['first_name']);
        static::assertSame('Mustermann', $customer['last_name']);
        static::assertTrue(password_verify('max@mustermann.de', (string) $customer['password']));
        static::assertSame('Willy-Brandt-Straße 1', $this->fetchOne("SELECT a.street FROM customer_address a INNER JOIN customer c ON c.default_billing_address_id = a.id WHERE c.email = 'max@mustermann.de'"));
    }

    /**
     * tests/run.sh switches the first flow by name off before the installation; the installation leaves every flow as
     * it was
     */
    public function testTheInstallationLeavesTheFlowsAsTheyWere(): void
    {
        static::assertSame(
            $this->connection()->fetchFirstColumn('SELECT name FROM flow ORDER BY name LIMIT 1'),
            $this->connection()->fetchFirstColumn('SELECT name FROM flow WHERE active = 0'),
        );
    }

    /**
     * the uninstall needs none of its services to refuse
     */
    public function testTheUninstallIsRefused(): void
    {
        $uninstall = (new \ReflectionClass(\Dvsn\DemoshopFoundation\Setup\Uninstall::class))->newInstanceWithoutConstructor();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('cannot be uninstalled');

        $uninstall->uninstall($this->createStub(\Shopware\Core\Framework\Plugin\Context\UninstallContext::class));
    }

    private function categoryName(mixed $categoryId, string $languageId): mixed
    {
        return $this->fetchOne('SELECT name FROM category_translation WHERE category_id = UNHEX(?) AND language_id = UNHEX(?)', $categoryId, $languageId);
    }
}
