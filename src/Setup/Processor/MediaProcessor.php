<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Processor;

use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\Setup\Helper\AbstractProcessor;
use Dvsn\DemoshopFoundation\Setup\Helper\DeliveryTrait;
use Shopware\Core\Content\Media\Aggregate\MediaDefaultFolder\MediaDefaultFolderDefinition;
use Shopware\Core\Content\Media\Aggregate\MediaFolder\MediaFolderDefinition;
use Shopware\Core\Content\Media\Aggregate\MediaFolderConfiguration\MediaFolderConfigurationDefinition;
use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Content\Media\MediaCollection;
use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * the media folders it is given, with their files: a folder is created with its default folder and its configuration
 * where it is missing; a file whose setting is empty gets the medium of its name that is already there or a new one,
 * private when its folder is, and the setting gets the medium, so a medium the shop set stays. the uninstall leaves
 * folders and media in the shop.
 */
class MediaProcessor extends AbstractProcessor
{
    use DeliveryTrait;

    /**
     * @param EntityRepository<MediaCollection> $mediaRepository
     * @param list<array{since: string, entity: string, name: string, private: bool, files: list<array{since: string, path: string, fileName: string, mimeType: string, configKey: string}>}> $mediaFolders
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly EntityRepository $mediaRepository,
        protected readonly FileSaver $fileSaver,
        protected readonly SystemConfigService $systemConfigService,
        protected readonly string $pluginPath,
        protected readonly array $mediaFolders,
    ) {
    }

    public function install(Context $context): void
    {
        $this->createMissing($this->getFirstVersion($this->mediaFolders), $this->getFirstVersion($this->getFiles()), $context);
    }

    public function update(string $previousVersion, Context $context): void
    {
        $this->createMissing($this->getDeliveredAfter($this->mediaFolders, $previousVersion), $this->getDeliveredAfter($this->getFiles(), $previousVersion), $context);
    }

    /**
     * @param list<array{entity: string, name: string, private: bool}> $folders
     * @param list<array{folder: string, path: string, fileName: string, mimeType: string, configKey: string}> $files
     */
    private function createMissing(array $folders, array $files, Context $context): void
    {
        foreach ($folders as $folder) {
            $this->getFolderId($folder['entity']);
        }

        $settings = [];
        $missing = [];

        foreach ($files as $file) {
            if (Uuid::isValid($this->systemConfigService->getString($file['configKey']))) {
                continue;
            }

            $mediaId = $this->connection->createQueryBuilder()
                ->select('LOWER(HEX(id))')
                ->from(MediaDefinition::ENTITY_NAME)
                ->where('file_name = :name')
                ->andWhere('file_extension = :extension')
                ->setParameter('name', $file['fileName'])
                ->setParameter('extension', pathinfo($file['path'], \PATHINFO_EXTENSION))
                ->setMaxResults(1)
                ->executeQuery()
                ->fetchOne();

            if (!\is_string($mediaId)) {
                $mediaId = Uuid::randomHex();
                $missing[$mediaId] = $file;
            }

            $settings[$file['configKey']] = $mediaId;
        }

        if ($missing !== []) {
            $media = [];

            foreach ($missing as $mediaId => $file) {
                $media[] = ['id' => $mediaId, 'private' => $this->isPrivate($file['folder']), 'mediaFolderId' => $this->getFolderId($file['folder'])];
            }

            $this->mediaRepository->create($media, $context);
        }

        foreach ($missing as $mediaId => $file) {
            $extension = pathinfo($file['path'], \PATHINFO_EXTENSION);
            $temporary = (string) tempnam(sys_get_temp_dir(), 'dvsn-media');
            copy($this->pluginPath . $file['path'], $temporary);
            $this->fileSaver->persistFileToMedia(new MediaFile($temporary, $file['mimeType'], $extension, (int) filesize($temporary)), $file['fileName'], $mediaId, $context);
            @unlink($temporary);
        }

        foreach ($settings as $key => $mediaId) {
            $this->systemConfigService->set($key, $mediaId);
        }
    }

    private function getFolderId(string $entity): string
    {
        $defaultFolderId = $this->connection->createQueryBuilder()
            ->select('id')
            ->from(MediaDefaultFolderDefinition::ENTITY_NAME)
            ->where('entity = :entity')
            ->setParameter('entity', $entity)
            ->executeQuery()
            ->fetchOne();
        $folderId = \is_string($defaultFolderId) ? $this->connection->createQueryBuilder()
            ->select('LOWER(HEX(id))')
            ->from(MediaFolderDefinition::ENTITY_NAME)
            ->where('default_folder_id = :id')
            ->setParameter('id', $defaultFolderId)
            ->executeQuery()
            ->fetchOne() : false;

        if (\is_string($folderId)) {
            return $folderId;
        }

        $folder = $this->getFolder($entity);
        $now = (new \DateTime())->format(Defaults::STORAGE_DATE_TIME_FORMAT);

        if (!\is_string($defaultFolderId)) {
            $defaultFolderId = Uuid::randomBytes();
            $this->connection->insert(MediaDefaultFolderDefinition::ENTITY_NAME, ['id' => $defaultFolderId, 'entity' => $entity, 'created_at' => $now]);
        }

        $configurationId = Uuid::randomBytes();
        $folderId = Uuid::randomHex();

        $this->connection->insert(MediaFolderConfigurationDefinition::ENTITY_NAME, [
            'id' => $configurationId,
            'create_thumbnails' => 0,
            'keep_aspect_ratio' => 1,
            'thumbnail_quality' => 80,
            'private' => (int) $this->isPrivate($entity),
            'no_association' => 1,
            'created_at' => $now,
        ]);
        $this->connection->insert(MediaFolderDefinition::ENTITY_NAME, [
            'id' => Uuid::fromHexToBytes($folderId),
            'default_folder_id' => $defaultFolderId,
            'name' => $folder['name'] ?? $entity,
            'media_folder_configuration_id' => $configurationId,
            'use_parent_configuration' => 0,
            'child_count' => 0,
            'created_at' => $now,
        ]);

        return $folderId;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getFolder(string $entity): ?array
    {
        foreach ($this->mediaFolders as $folder) {
            if ($folder['entity'] === $entity) {
                return $folder;
            }
        }

        return null;
    }

    private function isPrivate(string $entity): bool
    {
        return $this->getFolder($entity)['private'] ?? false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getFiles(): array
    {
        $files = [];

        foreach ($this->mediaFolders as $folder) {
            foreach ($folder['files'] as $file) {
                $files[] = [...$file, 'folder' => $folder['entity']];
            }
        }

        return $files;
    }
}
