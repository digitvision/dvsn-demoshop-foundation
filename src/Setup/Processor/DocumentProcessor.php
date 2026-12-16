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
use Shopware\Core\Checkout\Document\Aggregate\DocumentBaseConfig\DocumentBaseConfigCollection;
use Shopware\Core\Checkout\Document\Aggregate\DocumentBaseConfig\DocumentBaseConfigDefinition;
use Shopware\Core\Checkout\Document\Aggregate\DocumentBaseConfigSalesChannel\DocumentBaseConfigSalesChannelDefinition;
use Shopware\Core\Checkout\Document\Aggregate\DocumentType\DocumentTypeCollection;
use Shopware\Core\Checkout\Document\Aggregate\DocumentType\DocumentTypeDefinition;
use Shopware\Core\Checkout\Document\DocumentDefinition;
use Shopware\Core\Checkout\Document\Renderer\InvoiceRenderer;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * the documents it is given: document type, global settings and the links of the settings for all sales channels, each
 * created when it is missing and never written again; new settings start as a copy of the global settings of the
 * invoice, so company, bank and footer are those of the shop. the uninstall removes a document type with its
 * translations and settings, but not while the shop has documents of it.
 */
class DocumentProcessor extends AbstractProcessor
{
    use DatabaseTrait;
    use DeliveryTrait;
    use TranslationTrait;

    /**
     * @param EntityRepository<DocumentTypeCollection> $documentTypeRepository
     * @param EntityRepository<DocumentBaseConfigCollection> $documentBaseConfigRepository
     * @param list<array{since: string, documentType: array<string, mixed>, baseConfig: array<string, mixed>, salesChannelLinks: list<string>}> $documents
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly EntityRepository $documentTypeRepository,
        protected readonly EntityRepository $documentBaseConfigRepository,
        protected readonly array $documents,
    ) {
    }

    public function install(Context $context): void
    {
        $this->createMissing($this->getFirstVersion($this->documents), $context);
    }

    public function update(string $previousVersion, Context $context): void
    {
        $this->createMissing($this->getDeliveredAfter($this->documents, $previousVersion), $context);
    }

    public function uninstall(Context $context): void
    {
        foreach ($this->documents as $document) {
            $documentTypeId = $document['documentType']['id'];

            if (!$this->hasRows(DocumentDefinition::ENTITY_NAME, 'document_type_id', $documentTypeId)) {
                $this->deleteRows([[DocumentTypeDefinition::ENTITY_NAME, 'id', $documentTypeId]]);
            }
        }
    }

    /**
     * @param list<array{documentType: array<string, mixed>, baseConfig: array<string, mixed>, salesChannelLinks: list<string>}> $documents
     */
    private function createMissing(array $documents, Context $context): void
    {
        $types = [];
        $configs = [];

        foreach ($documents as $document) {
            if (!$this->exists(DocumentTypeDefinition::ENTITY_NAME, $document['documentType']['id'])) {
                $types[] = $this->parseTranslations($document['documentType']);
            }

            if (!$this->exists(DocumentBaseConfigDefinition::ENTITY_NAME, $document['baseConfig']['id'])) {
                $configs[] = [...$document['baseConfig'], 'documentTypeId' => $document['documentType']['id'], 'config' => $this->getInvoiceConfig()];
            }
        }

        if ($types !== []) {
            $this->documentTypeRepository->create($types, $context);
        }

        if ($configs !== []) {
            $this->documentBaseConfigRepository->create($configs, $context);
        }

        foreach ($documents as $document) {
            foreach ($document['salesChannelLinks'] as $linkId) {
                if ($this->exists(DocumentBaseConfigSalesChannelDefinition::ENTITY_NAME, $linkId)) {
                    continue;
                }

                $this->connection->insert(DocumentBaseConfigSalesChannelDefinition::ENTITY_NAME, [
                    'id' => Uuid::fromHexToBytes($linkId),
                    'document_base_config_id' => Uuid::fromHexToBytes($document['baseConfig']['id']),
                    'document_type_id' => Uuid::fromHexToBytes($document['documentType']['id']),
                    'created_at' => (new \DateTime())->format(Defaults::STORAGE_DATE_TIME_FORMAT),
                ]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getInvoiceConfig(): array
    {
        $config = $this->connection->createQueryBuilder()
            ->select('config.config')
            ->from(DocumentBaseConfigDefinition::ENTITY_NAME, 'config')
            ->innerJoin('config', DocumentTypeDefinition::ENTITY_NAME, 'type', 'type.id = config.document_type_id')
            ->where('type.technical_name = :technicalName')
            ->andWhere('config.global = 1')
            ->orderBy('config.created_at')
            ->setParameter('technicalName', InvoiceRenderer::TYPE)
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();

        $decoded = \is_string($config) ? json_decode($config, true) : null;

        return \is_array($decoded) ? $decoded : [];
    }
}
