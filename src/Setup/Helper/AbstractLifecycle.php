<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Helper;

use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\Setup\Custom\CustomProcessor;
use Dvsn\DemoshopFoundation\Setup\DataHolder\CustomFields;
use Dvsn\DemoshopFoundation\Setup\DataHolder\DbTables;
use Dvsn\DemoshopFoundation\Setup\DataHolder\Documents;
use Dvsn\DemoshopFoundation\Setup\DataHolder\Flows;
use Dvsn\DemoshopFoundation\Setup\DataHolder\ImportExportProfiles;
use Dvsn\DemoshopFoundation\Setup\DataHolder\MailTemplates;
use Dvsn\DemoshopFoundation\Setup\DataHolder\Media;
use Dvsn\DemoshopFoundation\Setup\DataHolder\NumberRanges;
use Dvsn\DemoshopFoundation\Setup\DataHolder\Promotions;
use Dvsn\DemoshopFoundation\Setup\DataHolder\Settings;
use Dvsn\DemoshopFoundation\Setup\Processor\CustomFieldProcessor;
use Dvsn\DemoshopFoundation\Setup\Processor\DocumentProcessor;
use Dvsn\DemoshopFoundation\Setup\Processor\FlowProcessor;
use Dvsn\DemoshopFoundation\Setup\Processor\ImportExportProfileProcessor;
use Dvsn\DemoshopFoundation\Setup\Processor\MailTemplateProcessor;
use Dvsn\DemoshopFoundation\Setup\Processor\MediaProcessor;
use Dvsn\DemoshopFoundation\Setup\Processor\NumberRangeProcessor;
use Dvsn\DemoshopFoundation\Setup\Processor\ProcessorInterface;
use Dvsn\DemoshopFoundation\Setup\Processor\PromotionProcessor;
use Dvsn\DemoshopFoundation\Setup\Processor\SettingProcessor;
use Dvsn\DemoshopFoundation\Setup\Processor\TableProcessor;
use Shopware\Core\Checkout\Document\Aggregate\DocumentBaseConfig\DocumentBaseConfigCollection;
use Shopware\Core\Checkout\Document\Aggregate\DocumentType\DocumentTypeCollection;
use Shopware\Core\Checkout\Promotion\PromotionCollection;
use Shopware\Core\Content\Flow\FlowCollection;
use Shopware\Core\Content\ImportExport\ImportExportProfileEntity;
use Shopware\Core\Content\MailTemplate\MailTemplateCollection;
use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\MediaCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\System\CustomField\Aggregate\CustomFieldSet\CustomFieldSetCollection;
use Shopware\Core\System\NumberRange\NumberRangeCollection;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerGroup\CustomerGroupCollection;
use Shopware\Core\Checkout\Customer\CustomerCollection;
use Shopware\Core\Content\Category\CategoryCollection;
use Shopware\Core\System\Country\CountryCollection;
use Shopware\Core\System\Language\LanguageCollection;
use Shopware\Core\System\SalesChannel\SalesChannelCollection;
use Shopware\Core\System\Salutation\SalutationCollection;
use Shopware\Core\System\Snippet\Aggregate\SnippetSet\SnippetSetCollection;
use Shopware\Core\System\User\UserCollection;

/**
 * what Install, Update, Activate, Deactivate and Uninstall share: the services of shopware the processors need, and the
 * processors with the data of their data holder in the one order every way runs them: the mail templates before the
 * flows that send them, the custom processor after the processors that create, the settings last, because the custom
 * processor reads settings of earlier versions that the update of the settings deletes. the custom processor gets every
 * service, so this class is the same in every plugin.
 */
abstract class AbstractLifecycle
{
    /**
     * @param EntityRepository<CustomFieldSetCollection> $customFieldSetRepository
     * @param EntityRepository<NumberRangeCollection> $numberRangeRepository
     * @param EntityRepository<DocumentTypeCollection> $documentTypeRepository
     * @param EntityRepository<DocumentBaseConfigCollection> $documentBaseConfigRepository
     * @param EntityRepository<MediaCollection> $mediaRepository
     * @param EntityRepository<MailTemplateCollection> $mailTemplateRepository
     * @param EntityRepository<FlowCollection> $flowRepository
     * @param EntityRepository<PromotionCollection> $promotionRepository
     * @param EntityRepository<EntityCollection<ImportExportProfileEntity>> $importExportProfileRepository
     * @param EntityRepository<CategoryCollection> $categoryRepository
     * @param EntityRepository<SalesChannelCollection> $salesChannelRepository
     * @param EntityRepository<SnippetSetCollection> $snippetSetRepository
     * @param EntityRepository<LanguageCollection> $languageRepository
     * @param EntityRepository<UserCollection> $userRepository
     * @param EntityRepository<CustomerCollection> $customerRepository
     * @param EntityRepository<CustomerGroupCollection> $customerGroupRepository
     * @param EntityRepository<SalutationCollection> $salutationRepository
     * @param EntityRepository<CountryCollection> $countryRepository
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly EntityRepository $customFieldSetRepository,
        protected readonly EntityRepository $numberRangeRepository,
        protected readonly EntityRepository $documentTypeRepository,
        protected readonly EntityRepository $documentBaseConfigRepository,
        protected readonly EntityRepository $mediaRepository,
        protected readonly EntityRepository $mailTemplateRepository,
        protected readonly EntityRepository $flowRepository,
        protected readonly EntityRepository $promotionRepository,
        protected readonly EntityRepository $importExportProfileRepository,
        protected readonly FileSaver $fileSaver,
        protected readonly SystemConfigService $systemConfigService,
        protected readonly EntityRepository $categoryRepository,
        protected readonly EntityRepository $salesChannelRepository,
        protected readonly EntityRepository $snippetSetRepository,
        protected readonly EntityRepository $languageRepository,
        protected readonly EntityRepository $userRepository,
        protected readonly EntityRepository $customerRepository,
        protected readonly EntityRepository $customerGroupRepository,
        protected readonly EntityRepository $salutationRepository,
        protected readonly EntityRepository $countryRepository,
        protected readonly string $pluginPath,
        protected readonly string $pluginName,
    ) {
    }

    /**
     * @return list<ProcessorInterface>
     */
    protected function getProcessors(): array
    {
        $mailTemplates = MailTemplates::getTemplates();

        return [
            new CustomFieldProcessor($this->connection, $this->customFieldSetRepository, CustomFields::CUSTOM_FIELD_SETS, CustomFields::REMOVED),
            new NumberRangeProcessor($this->connection, $this->numberRangeRepository, NumberRanges::NUMBER_RANGES),
            new DocumentProcessor($this->connection, $this->documentTypeRepository, $this->documentBaseConfigRepository, Documents::DOCUMENTS),
            new MediaProcessor($this->connection, $this->mediaRepository, $this->fileSaver, $this->systemConfigService, $this->pluginPath, Media::MEDIA_FOLDERS),
            new MailTemplateProcessor($this->connection, $this->mailTemplateRepository, $mailTemplates),
            new FlowProcessor($this->connection, $this->flowRepository, Flows::FLOWS, $mailTemplates),
            new PromotionProcessor($this->connection, $this->promotionRepository, Promotions::PROMOTIONS),
            new ImportExportProfileProcessor($this->connection, $this->importExportProfileRepository, ImportExportProfiles::PROFILES),
            new CustomProcessor(
                $this->connection,
                $this->customFieldSetRepository,
                $this->numberRangeRepository,
                $this->documentTypeRepository,
                $this->documentBaseConfigRepository,
                $this->mediaRepository,
                $this->mailTemplateRepository,
                $this->flowRepository,
                $this->promotionRepository,
                $this->importExportProfileRepository,
                $this->fileSaver,
                $this->systemConfigService,
                $this->categoryRepository,
                $this->salesChannelRepository,
                $this->snippetSetRepository,
                $this->languageRepository,
                $this->userRepository,
                $this->customerRepository,
                $this->customerGroupRepository,
                $this->salutationRepository,
                $this->countryRepository,
                $this->pluginPath,
                $this->pluginName
            ),
            new TableProcessor($this->connection, DbTables::TABLES),
            new SettingProcessor($this->connection, $this->pluginName, Settings::REMOVED),
        ];
    }
}
