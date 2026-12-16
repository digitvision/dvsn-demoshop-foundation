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
 * the media folders and files the plugin delivers; it delivers none (the pictures of the t-shirt come with the seed
 * scripts that ask for them)
 */
class Media
{
    /**
     * @var list<array{since: string, entity: string, name: string, private: bool, files: list<array{since: string, path: string, fileName: string, mimeType: string, configKey: string}>}>
     */
    public const MEDIA_FOLDERS = [];
}
