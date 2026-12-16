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
 * the mail templates the plugin delivers; it delivers none, a demo shop sends no mail
 */
class MailTemplates
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function getTemplates(): array
    {
        return [];
    }
}
