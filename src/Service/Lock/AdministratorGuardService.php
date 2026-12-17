<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lock;

use Dvsn\DemoshopFoundation\Service\Defaults\DemoAdministrator;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\User\UserCollection;

/**
 * keeps the login of the demo shop usable. a shop without this user has nothing to keep.
 */
class AdministratorGuardService implements AdministratorGuardServiceInterface
{
    /**
     * @param EntityRepository<UserCollection> $userRepository
     */
    public function __construct(
        private readonly EntityRepository $userRepository,
        private readonly PayloadInspectorServiceInterface $payloadInspectorService,
    ) {
    }

    public function isAdministrator(string $userId, Context $context): bool
    {
        $administratorId = $this->administratorId($context);

        return $administratorId !== null && strtolower($userId) === $administratorId;
    }

    public function changesAdministrator(?string $targetId, array $payload, Context $context): bool
    {
        $administratorId = $this->administratorId($context);
        if ($administratorId === null) {
            return false;
        }

        if (
            $targetId !== null
            && strtolower($targetId) === $administratorId
            && !$this->onlyChangeableFields($payload)
        ) {
            return true;
        }

        unset($payload['id']);

        return $this->payloadInspectorService->containsId($payload, $administratorId);
    }

    private function administratorId(Context $context): ?string
    {
        $criteria = (new Criteria())
            ->addFilter(new EqualsFilter('username', DemoAdministrator::USERNAME))
            ->setLimit(1);

        $id = $this->userRepository->searchIds($criteria, $context)->firstId();

        return $id === null ? null : strtolower($id);
    }

    /**
     * @param array<array-key, mixed> $payload
     */
    private function onlyChangeableFields(array $payload): bool
    {
        foreach ($payload as $field => $value) {
            if (!\in_array($field, DemoAdministrator::CHANGEABLE_FIELDS, true) || \is_array($value)) {
                return false;
            }
        }

        return true;
    }
}
