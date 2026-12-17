<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Lock;

use Dvsn\DemoshopFoundation\Tests\Integration\IntegrationTestCase;
use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;

/**
 * a visitor of the demo shop at the admin API: signed in with the prefilled login, by HTTP against the running shop.
 * what the shop writes is committed by its own process, so these tests run without the transaction of the others and
 * put back what they change.
 */
abstract class AdminApiTestCase extends IntegrationTestCase
{
    /**
     * @var array<string, string>
     */
    private array $tokens = [];

    protected function setUp(): void
    {
    }

    protected function tearDown(): void
    {
    }

    /**
     * @param array<array-key, mixed>|null $json
     * @param array<string, mixed> $options
     */
    protected function api(string $method, string $path, ?array $json = null, bool $verified = false, array $options = []): ResponseInterface
    {
        $headers = [
            'Host' => (string) getenv('SHOP_HOST'),
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->token($verified),
        ];

        if ($json !== null) {
            $options['json'] = $json;
        }

        return $this->client()->request($method, $path, ['headers' => $headers] + $options);
    }

    protected function assertLocked(ResponseInterface $response, string $code, string $message = ''): void
    {
        $body = (string) $response->getBody();

        static::assertSame(403, $response->getStatusCode(), $message . ' ' . $body);
        static::assertStringContainsString('"' . $code . '"', $body, $message);
    }

    protected function assertDone(ResponseInterface $response, string $message = ''): void
    {
        static::assertContains($response->getStatusCode(), [200, 204], $message . ' ' . $response->getBody());
    }

    protected function value(string $sql): mixed
    {
        return $this->connection()->fetchOne($sql);
    }

    protected function administratorId(): string
    {
        return (string) $this->value("SELECT LOWER(HEX(id)) FROM user WHERE username = 'admin'");
    }

    protected function signInStatus(string $password): int
    {
        return $this->client()->post('/api/oauth/token', [
            'headers' => ['Host' => (string) getenv('SHOP_HOST')],
            'json' => [
                'grant_type' => 'password',
                'client_id' => 'administration',
                'scope' => 'write',
                'username' => 'admin',
                'password' => $password,
            ],
        ])->getStatusCode();
    }

    private function token(bool $verified): string
    {
        $scope = $verified ? 'write user-verified' : 'write';

        if (!isset($this->tokens[$scope])) {
            $response = $this->client()->post('/api/oauth/token', [
                'headers' => ['Host' => (string) getenv('SHOP_HOST')],
                'json' => [
                    'grant_type' => 'password',
                    'client_id' => 'administration',
                    'scope' => $scope,
                    'username' => 'admin',
                    'password' => 'shopware',
                ],
            ]);
            $body = json_decode((string) $response->getBody(), true, 512, \JSON_THROW_ON_ERROR);
            static::assertIsArray($body);
            static::assertIsString($body['access_token'] ?? null);
            $this->tokens[$scope] = $body['access_token'];
        }

        return $this->tokens[$scope];
    }

    private function client(): Client
    {
        return new Client([
            'base_uri' => (string) getenv('SHOP_URL'),
            'http_errors' => false,
            'allow_redirects' => false,
            'timeout' => 120,
        ]);
    }
}
