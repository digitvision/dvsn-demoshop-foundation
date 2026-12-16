<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Storefront;

/**
 * the start page of the seed script, in german at the root and in english under /en
 */
class StartPageTest extends StorefrontTestCase
{
    public function testTheGermanStartPageShowsTheElementsInTheirOrder(): void
    {
        $response = $this->get('/');
        $html = (string) $response->getBody();

        static::assertSame(200, $response->getStatusCode());
        $welcome = strpos($html, 'Willkommen im Prüfshop der Demoshop Foundation.');
        $presents = strpos($html, 'Dieser Demoshop dient der Präsentation unserer Erweiterung');
        $products = strpos($html, 'Prüfprodukt B');
        static::assertNotFalse($welcome);
        static::assertNotFalse($presents);
        static::assertNotFalse($products);
        static::assertLessThan($presents, $welcome);
        static::assertLessThan($products, $presents);
        static::assertStringContainsString('alert-success', $html);
        static::assertStringContainsString('alert-warning', $html);
        static::assertMatchesRegularExpression('#class="dvsn-test-counter" src="/counter\?k=\d{10,}"#', $html);
        static::assertStringNotContainsString('--timestamp--', $html);
    }

    public function testTheEnglishStartPageShowsTheEnglishTexts(): void
    {
        $html = (string) $this->get('/en')->getBody();

        static::assertStringContainsString('Welcome to the test shop of the demoshop foundation.', $html);
        static::assertStringContainsString('Test product C', $html);
    }

    public function testTheStartPagesStayAsRecorded(): void
    {
        $this->assertSameAsRecorded('start', $this->main((string) $this->get('/')->getBody()));
        $this->assertSameAsRecorded('start-en', $this->main((string) $this->get('/en')->getBody()));
    }
}
