<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Shopware\Core\Content\Rule\RuleCollection;
use Shopware\Core\Content\Rule\RuleEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

class RuleLookupService implements RuleLookupServiceInterface
{
    /**
     * @param EntityRepository<RuleCollection> $ruleRepository
     */
    public function __construct(
        private readonly EntityRepository $ruleRepository,
    ) {
    }

    public function getAlwaysValid(Context $context): RuleEntity
    {
        return $this->ruleRepository->search(
            (new Criteria())
                ->addFilter(new EqualsFilter('conditions.type', 'alwaysValid'))
                ->addSorting(new FieldSorting('createdAt'), new FieldSorting('id'))
                ->setLimit(1),
            $context,
        )->getEntities()->first() ?? throw new \RuntimeException('the shop has no rule that is always valid');
    }
}
