<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Api\Controller\Lock;

use Dvsn\DemoshopFoundation\Api\Controller\Lock\AdministratorController;
use Dvsn\DemoshopFoundation\Api\Controller\Lock\RefusalController;
use Dvsn\DemoshopFoundation\Api\Controller\Lock\SettingController;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Api\Controller\FeatureFlagController;
use Shopware\Core\Framework\Api\Controller\IntegrationController;
use Shopware\Core\Framework\Api\Controller\UserController;
use Shopware\Core\Framework\App\Api\AppSecretRotationController;
use Shopware\Core\Framework\App\Api\ShopIdController;
use Shopware\Core\Framework\Mcp\Controller\McpServerController;
use Shopware\Core\Framework\Notification\Api\NotificationController;
use Shopware\Core\Framework\Store\Api\FirstRunWizardController;
use Shopware\Core\Framework\Store\Api\StoreController;
use Shopware\Core\Framework\Update\Api\UpdateController;
use Shopware\Core\PlatformRequest;
use Shopware\Core\Service\Api\PermissionController;
use Shopware\Core\Service\Api\ServiceController;
use Shopware\Core\System\Consent\Api\ConsentController;
use Shopware\Core\System\SystemConfig\Api\SystemConfigController;
use Shopware\Core\System\User\Api\UserRecoveryController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * a replaced route only works while shopware has a route of the same name, path and methods: then the administration
 * calls the replacement. the routes that hand on to shopware keep its rights as well.
 */
class RouteContractTest extends TestCase
{
    private const SHOPWARE = [
        FeatureFlagController::class,
        IntegrationController::class,
        UserController::class,
        AppSecretRotationController::class,
        ShopIdController::class,
        McpServerController::class,
        NotificationController::class,
        FirstRunWizardController::class,
        StoreController::class,
        UpdateController::class,
        PermissionController::class,
        ServiceController::class,
        ConsentController::class,
        SystemConfigController::class,
        UserRecoveryController::class,
    ];

    /**
     * routes of other plugins, which this test cannot read: name and path as the plugin names them
     */
    private const OTHER_PLUGINS = [
        'swag_security_api_config_saveconfig' => '/api/_action/swag-security/save-config',
        'swag_security_api_security_clearcontainercache' => '/api/_action/swag-security/clear-container-cache',
    ];

    private const HANDING_ON = [
        AdministratorController::class,
        SettingController::class,
    ];

    public function testEveryReplacedRouteHasShopwaresNamePathAndMethods(): void
    {
        $shopware = $this->routes(self::SHOPWARE);

        foreach ($this->routes([RefusalController::class, ...self::HANDING_ON]) as $name => $route) {
            if (isset(self::OTHER_PLUGINS[$name])) {
                static::assertSame(self::OTHER_PLUGINS[$name], $route['path'], $name);
                static::assertSame([], $route['methods'], $name);

                continue;
            }

            static::assertArrayHasKey($name, $shopware, $name);
            static::assertSame($shopware[$name]['path'], $route['path'], $name);
            static::assertSame($shopware[$name]['methods'], $route['methods'], $name);
        }
    }

    public function testTheRoutesThatHandOnKeepShopwaresRights(): void
    {
        $shopware = $this->routes(self::SHOPWARE);

        foreach ($this->routes(self::HANDING_ON) as $name => $route) {
            static::assertSame($shopware[$name]['defaults'], $route['defaults'], $name);
        }
    }

    public function testEveryRouteIsAnAdminApiRoute(): void
    {
        foreach ([RefusalController::class, ...self::HANDING_ON] as $class) {
            $arguments = (new \ReflectionClass($class))->getAttributes(Route::class)[0]->getArguments();

            static::assertSame(['api'], $arguments['defaults'][PlatformRequest::ATTRIBUTE_ROUTE_SCOPE] ?? null, $class);
        }
    }

    public function testTheSearchFindsARouteOfShopware(): void
    {
        $routes = $this->routes([SystemConfigController::class]);

        static::assertSame('/api/_action/system-config/batch', $routes['api.action.core.save.system-config.batch']['path']);
        static::assertSame(['POST'], $routes['api.action.core.save.system-config.batch']['methods']);
    }

    /**
     * the routes of the methods of the classes, by name
     *
     * @param list<class-string> $classes
     *
     * @return array<string, array{path: string, methods: list<string>, defaults: array<string, mixed>}>
     */
    private function routes(array $classes): array
    {
        $routes = [];
        foreach ($classes as $class) {
            foreach ((new \ReflectionClass($class))->getMethods() as $method) {
                foreach ($method->getAttributes(Route::class) as $attribute) {
                    $arguments = $attribute->getArguments();
                    $methods = array_map(strtoupper(...), (array) ($arguments['methods'] ?? []));
                    sort($methods);
                    $defaults = (array) ($arguments['defaults'] ?? []);
                    ksort($defaults);
                    $routes[(string) $arguments['name']] = [
                        'path' => '/' . ltrim((string) ($arguments['path'] ?? $arguments[0]), '/'),
                        'methods' => $methods,
                        'defaults' => $defaults,
                    ];
                }
            }
        }

        return $routes;
    }
}
