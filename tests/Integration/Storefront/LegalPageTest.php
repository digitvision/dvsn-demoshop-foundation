<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Storefront;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * the four legal pages and the footer that links them
 */
class LegalPageTest extends StorefrontTestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function pages(): iterable
    {
        yield 'impressum' => ['/impressum', 'Impressum', 'legal-impressum'];
        yield 'datenschutz' => ['/datenschutz', 'Datenschutzerkl', 'legal-datenschutz'];
        yield 'imprint' => ['/en/imprint', 'Imprint', 'legal-imprint'];
        yield 'privacy policy' => ['/en/privacy-policy', 'Privacy', 'legal-privacy-policy'];
    }

    #[DataProvider('pages')]
    public function testTheLegalPageShowsItsTextUnderTheDemoNotice(string $path, string $text, string $recording): void
    {
        $response = $this->get($path);
        $html = (string) $response->getBody();

        static::assertSame(200, $response->getStatusCode());
        static::assertStringContainsString($text, $html);
        static::assertStringContainsString('alert-danger', $html);
        $this->assertSameAsRecorded($recording, $this->main($html));
    }

    public function testTheTestRoutesAreGone(): void
    {
        static::assertSame(404, $this->get('/dvsn/demoshop-foundation/test/create-customer')->getStatusCode());
        static::assertSame(404, $this->get('/dvsn/demoshop-foundation/home/create-test-data')->getStatusCode());
    }

    public function testTheFooterLinksTheLegalPages(): void
    {
        $german = (string) $this->get('/')->getBody();
        $english = (string) $this->get('/en')->getBody();

        static::assertStringContainsString('href="/impressum"', $german);
        static::assertStringContainsString('href="/datenschutz"', $german);
        static::assertStringContainsString('>Impressum<', str_replace(["\n", ' '], '', $german));
        static::assertStringContainsString('href="/en/imprint"', $english);
        static::assertStringContainsString('href="/en/privacy-policy"', $english);
    }
}
