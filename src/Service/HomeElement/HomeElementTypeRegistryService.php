<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\HomeElement;

class HomeElementTypeRegistryService implements HomeElementTypeRegistryServiceInterface
{
    /**
     * @param iterable<HomeElementTypeServiceInterface> $types
     */
    public function __construct(
        private readonly iterable $types,
    ) {
    }

    public function get(string $name): HomeElementTypeServiceInterface
    {
        foreach ($this->types as $type) {
            if ($type->getName() === $name) {
                return $type;
            }
        }

        throw new \RuntimeException('the start page knows no element of the type ' . $name);
    }
}
