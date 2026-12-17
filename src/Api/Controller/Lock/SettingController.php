<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Api\Controller\Lock;

use Dvsn\DemoshopFoundation\Service\Lock\LockedException;
use Dvsn\DemoshopFoundation\Service\Lock\SettingGuardServiceInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Routing\ApiRouteScope;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SystemConfig\Api\SystemConfigController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * the routes that save the settings pages, under shopware's names: a key the demo shop keeps refuses the whole save,
 * every other save goes on to shopware's controller unchanged
 */
#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [ApiRouteScope::ID]])]
class SettingController
{
    public function __construct(
        private readonly SystemConfigController $systemConfigController,
        private readonly SettingGuardServiceInterface $settingGuardService,
    ) {
    }

    #[Route(
        path: '/api/_action/system-config',
        name: 'api.action.core.save.system-config',
        defaults: [PlatformRequest::ATTRIBUTE_ACL => ['system_config:update', 'system_config:create', 'system_config:delete']],
        methods: [Request::METHOD_POST]
    )]
    public function saveConfiguration(Request $request): JsonResponse
    {
        $keys = array_map(strval(...), array_keys($request->request->all()));

        $locked = $this->settingGuardService->lockedKeys($keys);
        if ($locked !== []) {
            throw LockedException::settings($locked);
        }

        return $this->systemConfigController->saveConfiguration($request);
    }

    #[Route(
        path: '/api/_action/system-config/batch',
        name: 'api.action.core.save.system-config.batch',
        defaults: [PlatformRequest::ATTRIBUTE_ACL => ['system_config:update', 'system_config:create', 'system_config:delete']],
        methods: [Request::METHOD_POST]
    )]
    public function batchSaveConfiguration(Request $request, Context $context): JsonResponse
    {
        $keys = [];
        foreach ($request->request->all() as $values) {
            if (\is_array($values)) {
                array_push($keys, ...array_map(strval(...), array_keys($values)));
            }
        }

        $locked = $this->settingGuardService->lockedKeys($keys);
        if ($locked !== []) {
            throw LockedException::settings($locked);
        }

        return $this->systemConfigController->batchSaveConfiguration($request, $context);
    }
}
