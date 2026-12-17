<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lock;

/**
 * looks into the data a route writes. a list of plain values, like the privileges of a role, is no nested write.
 */
class PayloadInspectorService implements PayloadInspectorServiceInterface
{
    public function containsNestedWrite(array $payload): bool
    {
        foreach ($payload as $value) {
            if (!\is_array($value)) {
                continue;
            }

            foreach ($value as $item) {
                if (\is_array($item)) {
                    return true;
                }
            }

            if (!array_is_list($value)) {
                return true;
            }
        }

        return false;
    }

    public function containsId(array $payload, string $id): bool
    {
        $id = strtolower($id);

        foreach ($payload as $key => $value) {
            if (\is_string($key) && strtolower($key) === $id) {
                return true;
            }

            if (\is_string($value) && strtolower($value) === $id) {
                return true;
            }

            if (\is_array($value) && $this->containsId($value, $id)) {
                return true;
            }
        }

        return false;
    }
}
