<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\DataHolder;

/**
 * the keys of the system config earlier versions had and this one has no more, which every update deletes
 */
class Settings
{
    /**
     * @var list<string>
     */
    public const REMOVED = [
        'DvsnDemoshopFoundation.config.status',
    ];
}
