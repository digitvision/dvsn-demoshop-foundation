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
use Dvsn\DemoshopFoundation\Setup\Helper\TranslationTrait;
use Shopware\Core\Content\MailTemplate\MailTemplateCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;

/**
 * the mail templates it is given, with their types: a template is created where the shop has no template type of its
 * technical name yet and never written again, so a template the shop has stays as it is. the uninstall leaves the
 * templates, so a shop that changed its mails keeps them on a new installation.
 */
class MailTemplateProcessor extends AbstractProcessor
{
    use DeliveryTrait;
    use TranslationTrait;

    /**
     * @param EntityRepository<MailTemplateCollection> $mailTemplateRepository
     * @param list<array<string, mixed>> $mailTemplates
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly EntityRepository $mailTemplateRepository,
        protected readonly array $mailTemplates,
    ) {
    }

    public function install(Context $context): void
    {
        $this->createMissing($this->getFirstVersion($this->mailTemplates), $context);
    }

    public function update(string $previousVersion, Context $context): void
    {
        $this->createMissing($this->getDeliveredAfter($this->mailTemplates, $previousVersion), $context);
    }

    /**
     * @param list<array<string, mixed>> $templates
     */
    private function createMissing(array $templates, Context $context): void
    {
        if ($templates === []) {
            return;
        }

        $existing = $this->connection->fetchFirstColumn(
            'SELECT `technical_name` FROM `mail_template_type` WHERE `technical_name` IN (:technicalNames)',
            ['technicalNames' => array_column(array_column($templates, 'mailTemplateType'), 'technicalName')],
            ['technicalNames' => ArrayParameterType::STRING]
        );
        $missing = [];

        foreach ($templates as $template) {
            if (\in_array($template['mailTemplateType']['technicalName'], $existing, true)) {
                continue;
            }

            $template = $this->parseTranslations($template);
            $template['mailTemplateType'] = $this->parseTranslations($template['mailTemplateType']);
            $missing[] = $template;
        }

        if ($missing !== []) {
            $this->mailTemplateRepository->create($missing, $context);
        }
    }
}
