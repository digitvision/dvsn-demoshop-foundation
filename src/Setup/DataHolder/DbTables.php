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
 * every table the migrations create, in the order the uninstall would drop them: a table stands before every table it
 * references. the uninstall of this plugin is refused (Uninstall), the list keeps the setup the same as in every plugin.
 */
class DbTables
{
    /**
     * @var list<string>
     */
    public const TABLES = [
        'dvsn_demoshop_foundation_home_element_translation',
        'dvsn_demoshop_foundation_home_element',
    ];
}
