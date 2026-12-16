<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Service\Placeholder;

use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\Service\Lookup\LanguageLookupServiceInterface;
use Dvsn\DemoshopFoundation\Service\Placeholder\PlaceholderPatcherService;
use Dvsn\DemoshopFoundation\Struct\Lookup\LanguagePairStruct;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Context;

/**
 * the placeholders of seed scripts: replaced inside strings, the longer number before the shorter one
 */
class PlaceholderPatcherServiceTest extends TestCase
{
    private const GERMAN = '0000000000000000000000000000000d';

    private const ENGLISH = '0000000000000000000000000000000e';

    private const PRODUCTS = [
        'SW1' => '00000000000000000000000000000001',
        'SW10' => '00000000000000000000000000000010',
        'SWDEMO10005.1' => '000000000000000000000000000051a1',
        'SWDEMO10005.10' => '000000000000000000000000000051a0',
    ];

    public function testEveryStringOfEveryLevelIsPatched(): void
    {
        $patched = $this->patcher()->patchArray([
            'id' => 'product-SW10',
            'nested' => ['deeper' => ['product-SW1', 'language-de'], 'quantity' => 3],
            'flag' => true,
            'empty' => null,
            'language-en' => 'kept as key',
        ], Context::createCLIContext());

        static::assertSame([
            'id' => self::PRODUCTS['SW10'],
            'nested' => ['deeper' => [self::PRODUCTS['SW1'], self::GERMAN], 'quantity' => 3],
            'flag' => true,
            'empty' => null,
            'language-en' => 'kept as key',
        ], $patched);
    }

    public function testTheLongerNumberWinsAndPlaceholdersInsideTextAreReplaced(): void
    {
        $patched = $this->patcher()->patchArray(['product-SWDEMO10005.10', 'product-SWDEMO10005.1', 'ids: product-SW1,product-SW10'], Context::createCLIContext());

        static::assertSame([
            self::PRODUCTS['SWDEMO10005.10'],
            self::PRODUCTS['SWDEMO10005.1'],
            'ids: ' . self::PRODUCTS['SW1'] . ',' . self::PRODUCTS['SW10'],
        ], $patched);
    }

    public function testSqlGetsBinaryIds(): void
    {
        $sql = $this->patcher()->patchSql('SELECT :language-en, :product-SW10 FROM x WHERE y = ":product-SW1"', Context::createCLIContext());

        static::assertSame('SELECT 0x' . self::ENGLISH . ', 0x' . self::PRODUCTS['SW10'] . ' FROM x WHERE y = "0x' . self::PRODUCTS['SW1'] . '"', $sql);
    }

    public function testUnknownNumbersStay(): void
    {
        static::assertSame(['product-UNKNOWN'], $this->patcher()->patchArray(['product-UNKNOWN'], Context::createCLIContext()));
    }

    private function patcher(): PlaceholderPatcherService
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('fetchAllKeyValue')->willReturn(self::PRODUCTS);
        $languages = $this->createStub(LanguageLookupServiceInterface::class);
        $languages->method('getPair')->willReturn(new LanguagePairStruct(self::GERMAN, self::ENGLISH));

        return new PlaceholderPatcherService($connection, $languages);
    }
}
