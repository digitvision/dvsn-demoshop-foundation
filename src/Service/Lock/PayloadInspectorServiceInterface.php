<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lock;

interface PayloadInspectorServiceInterface
{
    /**
     * whether a write payload carries other records than its own: a value that is an object or a list of objects
     *
     * @param array<array-key, mixed> $payload
     */
    public function containsNestedWrite(array $payload): bool;

    /**
     * whether an ID appears anywhere in a write payload, as a value or a key, at any depth, without case
     *
     * @param array<array-key, mixed> $payload
     */
    public function containsId(array $payload, string $id): bool;
}
