<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Content\Media\MediaService;
use Shopware\Core\Framework\Context;

class MediaCreatorService implements MediaCreatorServiceInterface
{
    public function __construct(
        private readonly MediaService $mediaService,
        private readonly string $pluginPath,
    ) {
    }

    public function createFromPicture(string $fileName, Context $context): string
    {
        $file = rtrim(str_replace('//', '/', $this->pluginPath), '/') . '/Resources/product-images/' . $fileName;

        $mediaFile = new MediaFile(
            $file,
            mime_content_type($file) ?: throw new \RuntimeException('the picture ' . $file . ' cannot be read'),
            pathinfo($file, \PATHINFO_EXTENSION),
            filesize($file) ?: 0,
        );

        return $this->mediaService->saveMediaFile($mediaFile, pathinfo($file, \PATHINFO_FILENAME), $context, 'product', null, false);
    }
}
