<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Placeholder;

use Shopware\Core\Framework\Context;

interface PlaceholderPatcherServiceInterface
{
    /**
     * the write payload of a seed script with product-<number>, language-de and language-en replaced by ids, in every
     * string of every level; other values stay as they are
     *
     * @param array<mixed> $payload
     *
     * @return array<mixed>
     */
    public function patchArray(array $payload, Context $context): array;

    /**
     * SQL of a seed script with :product-<number>, :language-de and :language-en replaced by binary ids (0x...)
     */
    public function patchSql(string $query, Context $context): string;
}
