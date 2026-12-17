<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Lock;

use Dvsn\DemoshopFoundation\Api\Controller\Lock\RefusalController;
use Dvsn\DemoshopFoundation\Service\Lock\LockedException;
use Symfony\Component\Routing\RouterInterface;

class RefusalTest extends AdminApiTestCase
{
    public function testEveryRefusedRouteAnswersThatItIsLocked(): void
    {
        /** @var RouterInterface $router */
        $router = $this->container()->get('router');

        $refused = 0;
        foreach ($router->getRouteCollection() as $name => $route) {
            if ($route->getDefault('_controller') !== RefusalController::class . '::refuse') {
                continue;
            }
            $path = (string) preg_replace('/\{\w+\}/', 'probe', $route->getPath());
            $method = $route->getMethods()[0] ?? 'GET';
            $response = $this->api($method, $path, $method === 'GET' ? null : []);

            // the MCP server answers in JSON-RPC; POST /api/notification reaches the data route of the same path first,
            // which shopware refuses itself
            if (\in_array($path, ['/api/_mcp', '/api/notification'], true)) {
                static::assertSame(403, $response->getStatusCode(), $name);
            } else {
                $this->assertLocked($response, LockedException::ROUTE, $name);
            }
            ++$refused;
        }

        static::assertSame(28, $refused);
    }

    public function testReadingStaysOpen(): void
    {
        static::assertSame(200, $this->api('GET', '/api/_action/update/check')->getStatusCode());
        static::assertSame(200, $this->api('GET', '/api/_action/system-config?domain=core.mailerSettings')->getStatusCode());
        static::assertSame(200, $this->api('POST', '/api/search/plugin', [])->getStatusCode());
    }
}
