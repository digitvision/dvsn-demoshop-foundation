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
 * the base of the custom processor of a plugin: it gets every service of the setup in the order of AbstractLifecycle, so
 * the custom processor takes the ones it needs and the line that builds it is the same in every plugin.
 */
abstract class AbstractCustomProcessor extends AbstractProcessor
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
}
