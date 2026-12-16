<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Setup\Processor;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Dvsn\DemoshopFoundation\Setup\Helper\AbstractProcessor;
use Dvsn\DemoshopFoundation\Setup\Helper\DeliveryTrait;
use Dvsn\DemoshopFoundation\Setup\Helper\SystemConfigTrait;
use Dvsn\DemoshopFoundation\Setup\Helper\TranslationTrait;
use Shopware\Core\Content\Flow\FlowCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * the flows it is given, with their actions: a flow is created where the shop does not have it, with its name in the
 * default language of the shop and its actions one after the other: a mail gets the template of its type (the one of
 * the mail templates it is given when the shop still has it, else the oldest) and its recipient, every other action
 * goes as listed; a flow whose mail has no template in the shop is left out. a flow is never written again, so a flow
 * the shop changed, switched off or deleted stays as it is. the uninstall leaves the flows.
 */
class FlowProcessor extends AbstractProcessor
{
    use DeliveryTrait;
    use SystemConfigTrait;
    use TranslationTrait;

    /**
     * @param EntityRepository<FlowCollection> $flowRepository
     * @param list<array<string, mixed>> $flows
     * @param list<array<string, mixed>> $mailTemplates
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly EntityRepository $flowRepository,
        protected readonly array $flows,
        protected readonly array $mailTemplates,
    ) {
    }

    public function install(Context $context): void
    {
        $this->createMissing($this->getFirstVersion($this->flows), $context);
    }

    public function update(string $previousVersion, Context $context): void
    {
        $this->createMissing($this->getDeliveredAfter($this->flows, $previousVersion), $context);
    }

    /**
     * @param list<array<string, mixed>> $flows
     */
    private function createMissing(array $flows, Context $context): void
    {
        if ($flows === []) {
            return;
        }

        $existing = $this->connection->fetchFirstColumn(
            'SELECT LOWER(HEX(`id`)) FROM `flow` WHERE `id` IN (:ids)',
            ['ids' => Uuid::fromHexToBytesList(array_column($flows, 'id'))],
            ['ids' => ArrayParameterType::BINARY]
        );
        $technicalNames = [];

        foreach ($flows as $flow) {
            foreach ($flow['sequences'] as $sequence) {
                if (isset($sequence['config']['mailTemplate'])) {
                    $technicalNames[] = $sequence['config']['mailTemplate'];
                }
            }
        }

        $templates = $this->getTemplates($technicalNames);
        $language = $this->getDefaultLanguageGroup();
        $missing = [];

        foreach ($flows as $flow) {
            $sequences = $this->getSequences($flow['sequences'], $templates);

            if (\in_array($flow['id'], $existing, true) || $sequences === null) {
                continue;
            }

            $missing[] = [
                'id' => $flow['id'],
                'name' => $flow['translations'][$language]['name'],
                'description' => $flow['translations'][$language]['description'],
                'eventName' => $flow['eventName'],
                'active' => $flow['active'],
                'priority' => 1,
                'sequences' => $sequences,
            ];
        }

        if ($missing !== []) {
            $this->flowRepository->create($missing, $context);
        }
    }

    /**
     * @param list<array{id: string, actionName: string, config: array<string, mixed>}> $sequences
     * @param array<string, array{string, string}> $templates technical name => template id and type id
     * @return list<array<string, mixed>>|null
     */
    private function getSequences(array $sequences, array $templates): ?array
    {
        $payload = [];

        foreach ($sequences as $position => $sequence) {
            $config = $sequence['config'];

            if (isset($config['mailTemplate'])) {
                if (!isset($templates[$config['mailTemplate']])) {
                    return null;
                }

                [$templateId, $typeId] = $templates[$config['mailTemplate']];
                $recipient = $this->getRecipient((string) ($config['recipient'] ?? 'default'));
                $documentTypeIds = $config['documentTypeIds'] ?? [];
                unset($config['mailTemplate'], $config['recipient'], $config['documentTypeIds']);
                $config = [
                    'mailTemplateId' => $templateId,
                    'mailTemplateTypeId' => $typeId,
                    'recipient' => $recipient,
                    'documentTypeIds' => $documentTypeIds,
                    ...$config,
                ];
            }

            $payload[] = [
                'id' => $sequence['id'],
                'actionName' => $sequence['actionName'],
                'config' => $config,
                'position' => $position + 1,
                'displayGroup' => 1,
                'trueCase' => false,
                'parentId' => null,
                'ruleId' => null,
            ];
        }

        return $payload;
    }

    /**
     * @param list<string> $technicalNames
     * @return array<string, array{string, string}> technical name => template id and type id
     */
    private function getTemplates(array $technicalNames): array
    {
        if ($technicalNames === []) {
            return [];
        }

        $delivered = array_column($this->mailTemplates, 'id');
        $rows = $this->connection->fetchAllAssociative(
            'SELECT LOWER(HEX(`template`.`id`)) AS `id`, LOWER(HEX(`template`.`mail_template_type_id`)) AS `typeId`, `type`.`technical_name` AS `technicalName`
            FROM `mail_template` `template`
            INNER JOIN `mail_template_type` `type` ON `type`.`id` = `template`.`mail_template_type_id`
            WHERE `type`.`technical_name` IN (:technicalNames)
            ORDER BY `template`.`created_at`',
            ['technicalNames' => array_values(array_unique($technicalNames))],
            ['technicalNames' => ArrayParameterType::STRING]
        );

        $templates = [];

        foreach ($rows as $row) {
            if (!isset($templates[$row['technicalName']]) || \in_array($row['id'], $delivered, true)) {
                $templates[$row['technicalName']] = [$row['id'], $row['typeId']];
            }
        }

        return $templates;
    }

    /**
     * @return array{type: string, data: array<string, string>}
     */
    private function getRecipient(string $recipient): array
    {
        if ($recipient === 'admin') {
            return ['type' => 'admin', 'data' => []];
        }

        if ($recipient !== 'shop') {
            return ['type' => 'default', 'data' => []];
        }

        $address = $this->getSystemConfigValue('core.basicInformation.email');
        $address = \is_string($address) ? trim($address) : '';

        return $address !== '' ? ['type' => 'custom', 'data' => [$address => $address]] : ['type' => 'admin', 'data' => []];
    }
}
