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
use Shopware\Core\Framework\Routing\ApiRouteScope;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * takes the place of shopware's routes that a demo shop does without, under their names, paths and methods: shopware
 * account and first run wizard, the installer and the plugin switch of the shopware update, feature flags, secret and
 * shop ID of the apps, shopware services, usage data, integrations, notices to all users of the administration, MCP,
 * the password of the account recovery, and the switches of the security plugin of shopware, which turn its fixes off
 */
#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [ApiRouteScope::ID]])]
class RefusalController
{
    #[Route(path: '/api/_action/store/login', name: 'api.custom.store.login', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/_action/store/frw/login', name: 'api.custom.store.frw.login', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/_action/store/frw/start', name: 'api.custom.store.frw.start', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/_action/store/frw/finish', name: 'api.custom.store.frw.finish', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/_action/store/verify-license-domain', name: 'api.custom.store.verify-license-domain', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/_action/update/download-recovery', name: 'api.custom.updateapi.download-recovery', methods: [Request::METHOD_GET])]
    #[Route(path: '/api/_action/update/deactivate-plugins', name: 'api.custom.updateapi.deactivate-plugins', methods: [Request::METHOD_GET])]
    #[Route(path: '/api/_action/feature-flag/enable/{feature}', name: 'api.action.feature-flag.enable', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/_action/feature-flag/disable/{feature}', name: 'api.action.feature-flag.disable', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/_action/app-system/secret/rotate', name: 'api.action.app.secret.rotate', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/app-system/shop-id/change', name: 'api.app_system.shop_id.change', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/services/enable', name: 'api.services.enable', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/services/disable', name: 'api.services.disable', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/services/permissions/grant/{revision}', name: 'api.services.permissions.grant', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/services/permissions/revoke', name: 'api.services.permissions.revoke', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/services/trigger-update', name: 'api.services.trigger-update', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/service/activate/{serviceName}', name: 'api.service.activate', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/service/deactivate/{serviceName}', name: 'api.service.deactivate', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/service/uninstall/{serviceName}', name: 'api.service.uninstall', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/consents/accept', name: 'api.consents.accept', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/consents/revoke', name: 'api.consents.revoke', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/integration', name: 'api.integration.create', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/integration/{integrationId}', name: 'api.integration.update', methods: [Request::METHOD_PATCH])]
    #[Route(path: '/api/notification', name: 'api.notification', methods: [Request::METHOD_POST])]
    #[Route(path: '/api/_action/swag-security/save-config', name: 'swag_security_api_config_saveconfig')]
    #[Route(path: '/api/_action/swag-security/clear-container-cache', name: 'swag_security_api_security_clearcontainercache')]
    #[Route(path: '/api/_mcp', name: 'api.mcp.endpoint', methods: [Request::METHOD_GET, Request::METHOD_POST, Request::METHOD_DELETE, Request::METHOD_OPTIONS])]
    #[Route(path: '/api/_action/user/user-recovery/password', name: 'api.action.user.user-recovery.password', methods: [Request::METHOD_PATCH])]
    public function refuse(): Response
    {
        throw LockedException::route();
    }
}
