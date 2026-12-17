<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lock;

use Shopware\Core\Framework\Context;

interface AdministratorGuardServiceInterface
{
    /**
     * whether the user is the login every visitor of the demo shop uses
     */
    public function isAdministrator(string $userId, Context $context): bool;

    /**
     * whether a write would change the login of the demo shop in a way that keeps the next visitor out: on the record
     * itself anything beyond name, language, picture and time zone, from any other record any reach into it
     *
     * @param string|null $targetId the record the payload writes, null when it creates one with a new ID
     * @param array<array-key, mixed> $payload
     */
    public function changesAdministrator(?string $targetId, array $payload, Context $context): bool;
}
