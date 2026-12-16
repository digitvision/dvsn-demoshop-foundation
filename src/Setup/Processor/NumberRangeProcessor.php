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
use Shopware\Core\Checkout\Document\DocumentDefinition;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\System\NumberRange\Aggregate\NumberRangeType\NumberRangeTypeDefinition;
use Shopware\Core\System\NumberRange\NumberRangeCollection;
use Shopware\Core\System\NumberRange\NumberRangeDefinition;

/**
 * the number ranges it is given, with their type: created when they are missing, never written again, so pattern, start
 * and name the shop changed stay. the uninstall removes each with its state, the type last; a number range with
 * keepWhileDocumentsOf stays while the shop has documents of that type.
 */
class NumberRangeProcessor extends AbstractProcessor
{
    use DatabaseTrait;
    use DeliveryTrait;
    use TranslationTrait;

    /**
     * @param EntityRepository<NumberRangeCollection> $numberRangeRepository
     * @param list<array<string, mixed>> $numberRanges
     */
    public function __construct(
        protected readonly Connection $connection,
        protected readonly EntityRepository $numberRangeRepository,
        protected readonly array $numberRanges,
    ) {
    }

    public function install(Context $context): void
    {
        $this->createMissing($this->getFirstVersion($this->numberRanges), $context);
    }

    public function update(string $previousVersion, Context $context): void
    {
        $this->createMissing($this->getDeliveredAfter($this->numberRanges, $previousVersion), $context);
    }

    public function uninstall(Context $context): void
    {
        foreach ($this->numberRanges as $numberRange) {
            if (isset($numberRange['keepWhileDocumentsOf']) && $this->hasRows(DocumentDefinition::ENTITY_NAME, 'document_type_id', $numberRange['keepWhileDocumentsOf'])) {
                continue;
            }

            // translations and links to sales channels go with number range and type through their foreign keys; the
            // state has none
            $this->deleteRows([
                ['number_range_state', 'number_range_id', $numberRange['id']],
                [NumberRangeDefinition::ENTITY_NAME, 'id', $numberRange['id']],
                [NumberRangeTypeDefinition::ENTITY_NAME, 'id', $numberRange['type']['id']],
            ]);
        }
    }

    /**
     * @param list<array<string, mixed>> $numberRanges
     */
    private function createMissing(array $numberRanges, Context $context): void
    {
        $missing = [];

        foreach ($numberRanges as $numberRange) {
            unset($numberRange['keepWhileDocumentsOf']);

            if ($this->exists(NumberRangeDefinition::ENTITY_NAME, $numberRange['id'])) {
                continue;
            }

            $type = $numberRange['type'];
            $numberRange = $this->parseTranslations($numberRange);
            $numberRange['type'] = $this->exists(NumberRangeTypeDefinition::ENTITY_NAME, $type['id']) ? ['id' => $type['id']] : $this->parseTranslations($type);
            $missing[] = $numberRange;
        }

        if ($missing !== []) {
            $this->numberRangeRepository->create($missing, $context);
        }
    }
}
