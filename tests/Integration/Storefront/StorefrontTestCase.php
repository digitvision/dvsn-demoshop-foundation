<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Storefront;

use Dvsn\DemoshopFoundation\Tests\Integration\IntegrationTestCase;
use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;

/**
 * requests to the storefront of the shop the tests run in, under the host of its domains
 */
abstract class StorefrontTestCase extends IntegrationTestCase
{
    protected function get(string $path): ResponseInterface
    {
        $client = new Client([
            'base_uri' => (string) getenv('SHOP_URL'),
            'http_errors' => false,
            'allow_redirects' => false,
            'timeout' => 120,
        ]);

        return $client->get($path, ['headers' => ['Host' => (string) getenv('SHOP_HOST')]]);
    }

    /**
     * the content of the main element, with what changes from run to run masked: ids, numbers of nine or more digits,
     * nonces, image addresses and the cache buster of assets
     */
    protected function main(string $html): string
    {
        $start = strpos($html, '<main');
        $end = strrpos($html, '</main>');
        static::assertNotFalse($start);
        static::assertNotFalse($end);
        $main = substr($html, $start, $end - $start);
        $main = (string) preg_replace('/\b[0-9a-f]{32}\b/', '<id>', $main);
        $main = (string) preg_replace('/\b\d{9,}\b/', '<n>', $main);
        $main = (string) preg_replace('/\s(?:nonce|src|srcset|data-srcset|sizes)="[^"]*"/', '', $main);

        return rtrim((string) preg_replace('/[ \t]+$/m', '', $main)) . "\n";
    }

    /**
     * compares with the recorded page; without a recording it writes one next to the test and fails
     */
    protected function assertSameAsRecorded(string $name, string $actual): void
    {
        $file = __DIR__ . '/snapshot/' . $name . '.html';
        if (!is_file($file)) {
            file_put_contents(sys_get_temp_dir() . '/' . $name . '.html', $actual);
            static::fail('no recording ' . $name . '.html yet, written to ' . sys_get_temp_dir() . '/' . $name . '.html');
        }

        static::assertSame((string) file_get_contents($file), $actual);
    }
}
