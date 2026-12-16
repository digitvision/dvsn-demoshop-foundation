<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\HomeElement;

interface HomeElementTypeRegistryServiceInterface
{
    /**
     * the kind of element by its name; an unknown name stops the caller
     */
    public function get(string $name): HomeElementTypeServiceInterface;
}
