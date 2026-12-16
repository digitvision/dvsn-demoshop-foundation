<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Service;

use Dvsn\DemoshopFoundation\Tests\Integration\IntegrationTestCase;

/**
 * the demo t-shirt with the colours yellow and green; the seed script of the test shop has called it once
 */
class VariantServiceTest extends IntegrationTestCase
{
    public function testTheTshirtHasTenVariantsEachWithTheCoverOfItsColour(): void
    {
        $parent = $this->fetchOne("SELECT LOWER(HEX(id)) FROM product WHERE product_number = 'SWDEMO10005'");
        $variants = $this->connection()->fetchAllKeyValue(
            'SELECT p.product_number, m.file_name FROM product p
             INNER JOIN product_media pm ON pm.id = p.product_media_id
             INNER JOIN media m ON m.id = pm.media_id
             WHERE p.parent_id = UNHEX(?) ORDER BY p.product_number',
            [$parent],
        );

        static::assertCount(10, $variants);
        static::assertSame('t-shirt-blue-600x600', $variants['SWDEMO10005.1']);
        static::assertSame('t-shirt-red-600x600', $variants['SWDEMO10005.3']);
        static::assertSame('t-shirt-white-600x600', $variants['SWDEMO10005.6']);
        static::assertSame('t-shirt-yellow-600x600', $variants['SWDEMO10005.7']);
        static::assertSame('t-shirt-green-600x600', $variants['SWDEMO10005.10']);
        static::assertSame(['Gelb', 'XL'], $this->optionNames('SWDEMO10005.7'));
        static::assertSame(['Grün', 'M'], $this->optionNames('SWDEMO10005.10'));
    }

    /**
     * the german names of the options of a variant, sorted
     *
     * @return list<string>
     */
    private function optionNames(string $number): array
    {
        $names = $this->connection()->fetchFirstColumn(
            "SELECT t.name FROM product p
             INNER JOIN product_option o ON o.product_id = p.id
             INNER JOIN property_group_option_translation t ON t.property_group_option_id = o.property_group_option_id
             INNER JOIN language l ON l.id = t.language_id
             INNER JOIN locale lo ON lo.id = l.locale_id AND lo.code = 'de-DE'
             WHERE p.product_number = ? ORDER BY t.name",
            [$number],
        );

        return array_map(static fn (mixed $name): string => (string) $name, $names);
    }

    public function testTheNewColoursAndTheCorrectedColourValues(): void
    {
        $colours = $this->connection()->fetchFirstColumn('SELECT color_hex_code FROM property_group_option WHERE color_hex_code IS NOT NULL ORDER BY color_hex_code');

        static::assertContains('#ffbd5d', $colours);
        static::assertContains('#3cc263', $colours);
        static::assertContains('#29b6d1', $colours);
        static::assertNotContains('#0000ffff', $colours);
        static::assertNotContains('#ff0000ff', $colours);
    }

    public function testASecondCallChangesNothing(): void
    {
        $before = $this->fetchOne('SELECT COUNT(*) FROM product') . '/' . $this->fetchOne('SELECT COUNT(*) FROM media') . '/' . $this->fetchOne('SELECT COUNT(*) FROM property_group_option');

        $this->variantService()->updateTshirt();

        static::assertSame($before, $this->fetchOne('SELECT COUNT(*) FROM product') . '/' . $this->fetchOne('SELECT COUNT(*) FROM media') . '/' . $this->fetchOne('SELECT COUNT(*) FROM property_group_option'));
    }
}
