<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Api\Controller\Lock;

use Dvsn\DemoshopFoundation\Service\Lock\AdministratorGuardServiceInterface;
use Dvsn\DemoshopFoundation\Service\Lock\LockedException;
use Dvsn\DemoshopFoundation\Service\Lock\PayloadInspectorServiceInterface;
use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Controller\UserController;
use Shopware\Core\Framework\Api\Response\ResponseFactoryInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Routing\ApiRouteScope;
use Shopware\Core\PlatformRequest;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * the routes that write users and roles, under shopware's names. they keep the login of the demo shop usable, and the
 * two that write in the system context (own profile, roles) save no nested data, which would pass every write
 * protection. what passes goes on to shopware's controller unchanged.
 */
#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [ApiRouteScope::ID]])]
class AdministratorController
{
    public function __construct(
        private readonly UserController $userController,
        private readonly AdministratorGuardServiceInterface $administratorGuardService,
        private readonly PayloadInspectorServiceInterface $payloadInspectorService,
    ) {
    }

    #[Route(
        path: '/api/user',
        name: 'api.user.create',
        defaults: ['auth_required' => true, PlatformRequest::ATTRIBUTE_ACL => ['user:create']],
        methods: [Request::METHOD_POST]
    )]
    public function createUser(Request $request, Context $context, ResponseFactoryInterface $factory): Response
    {
        $payload = $request->request->all();
        $targetId = \is_string($payload['id'] ?? null) ? $payload['id'] : null;

        if ($this->administratorGuardService->changesAdministrator($targetId, $payload, $context)) {
            throw LockedException::administrator();
        }

        return $this->userController->upsertUser(null, $request, $context, $factory);
    }

    #[Route(
        path: '/api/user/{userId}',
        name: 'api.user.update',
        defaults: ['auth_required' => true, PlatformRequest::ATTRIBUTE_ACL => ['user:update']],
        methods: [Request::METHOD_PATCH]
    )]
    public function updateUser(string $userId, Request $request, Context $context, ResponseFactoryInterface $factory): Response
    {
        if ($this->administratorGuardService->changesAdministrator($userId, $request->request->all(), $context)) {
            throw LockedException::administrator();
        }

        return $this->userController->updateUser($userId, $request, $context, $factory);
    }

    #[Route(
        path: '/api/user/{userId}',
        name: 'api.user.delete',
        defaults: ['auth_required' => true, PlatformRequest::ATTRIBUTE_ACL => ['user:delete']],
        methods: [Request::METHOD_DELETE]
    )]
    public function deleteUser(string $userId, Request $request, Context $context, ResponseFactoryInterface $factory): Response
    {
        if ($this->administratorGuardService->isAdministrator($userId, $context)) {
            throw LockedException::administrator();
        }

        return $this->userController->deleteUser($userId, $request, $context, $factory);
    }

    #[Route(
        path: '/api/_info/me',
        name: 'api.change.me',
        defaults: ['auth_required' => true, PlatformRequest::ATTRIBUTE_ACL => ['user_change_me']],
        methods: [Request::METHOD_PATCH]
    )]
    public function updateMe(Context $context, Request $request, ResponseFactoryInterface $factory): Response
    {
        $payload = $request->request->all();
        $source = $context->getSource();
        $userId = $source instanceof AdminApiSource ? $source->getUserId() : null;

        if ($this->payloadInspectorService->containsNestedWrite($payload)) {
            throw LockedException::nestedWrite();
        }

        if ($this->administratorGuardService->changesAdministrator($userId, $payload, $context)) {
            throw LockedException::administrator();
        }

        return $this->userController->updateMe($context, $request, $factory);
    }

    #[Route(
        path: '/api/acl-role',
        name: 'api.acl_role.create',
        defaults: ['auth_required' => true, PlatformRequest::ATTRIBUTE_ACL => ['acl_role:create']],
        methods: [Request::METHOD_POST]
    )]
    public function createRole(Request $request, Context $context, ResponseFactoryInterface $factory): Response
    {
        if ($this->payloadInspectorService->containsNestedWrite($request->request->all())) {
            throw LockedException::nestedWrite();
        }

        return $this->userController->upsertRole(null, $request, $context, $factory);
    }

    #[Route(
        path: '/api/acl-role/{roleId}',
        name: 'api.acl_role.update',
        defaults: ['auth_required' => true, PlatformRequest::ATTRIBUTE_ACL => ['acl_role:update']],
        methods: [Request::METHOD_PATCH]
    )]
    public function updateRole(string $roleId, Request $request, Context $context, ResponseFactoryInterface $factory): Response
    {
        if ($this->payloadInspectorService->containsNestedWrite($request->request->all())) {
            throw LockedException::nestedWrite();
        }

        return $this->userController->updateRole($roleId, $request, $context, $factory);
    }
}
