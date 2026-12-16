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
use Dvsn\DemoshopFoundation\Setup\Helper\DatabaseTrait;
use Dvsn\DemoshopFoundation\Setup\Helper\DeliveryTrait;
use Dvsn\DemoshopFoundation\Setup\Helper\TranslationTrait;
use Shopware\Core\Content\ImportExport\ImportExportProfileDefinition;
use Shopware\Core\Content\ImportExport\ImportExportProfileEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;

/**
 * the profiles of the import and export of shopware it is given: a profile is created where the shop does not have it and
 * never written again. the uninstall removes them by their id with their translations, straight from the table, because
 * the DAL keeps profiles of the system; a copy the shop made of one has an id of its own and stays.
 */
class ImportExportProfileProcessor extends AbstractProcessor
{
    use DatabaseTrait;
    use DeliveryTrait;
    use TranslationTrait;

    /**
     * @param EntityRepository<EntityCollection<ImportExportProfileEntity>> $importExportProfileRepository
     * @param list<array<string, mixed>> $profiles
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly EntityRepository $importExportProfileRepository,
        protected readonly array $profiles,
    ) {
    }

    public function install(Context $context): void
    {
        $this->createMissing($this->getFirstVersion($this->profiles), $context);
    }

    public function update(string $previousVersion, Context $context): void
    {
        $this->createMissing($this->getDeliveredAfter($this->profiles, $previousVersion), $context);
    }

    public function uninstall(Context $context): void
    {
        // the translations and the logs of the profile follow through their foreign keys
        $this->deleteRows(array_map(static fn (array $profile): array => [ImportExportProfileDefinition::ENTITY_NAME, 'id', $profile['id']], $this->profiles));
    }

    /**
     * @param list<array<string, mixed>> $profiles
     */
    private function createMissing(array $profiles, Context $context): void
    {
        $missing = array_values(array_filter($profiles, fn (array $profile): bool => !$this->exists(ImportExportProfileDefinition::ENTITY_NAME, $profile['id'])));

        if ($missing !== []) {
            $this->importExportProfileRepository->create(array_map(fn (array $profile): array => $this->parseTranslations($profile), $missing), $context);
        }
    }
}
