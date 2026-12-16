<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Random;

use Shopware\Core\Content\Rule\RuleCollection;
use Shopware\Core\Content\Rule\RuleEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

class RuleFinderService implements RuleFinderServiceInterface
{
    /**
     * @param EntityRepository<RuleCollection> $ruleRepository
     */
    public function __construct(
        private readonly EntityRepository $ruleRepository,
        private readonly RandomSelectorServiceInterface $randomSelectorService,
    ) {
    }

    public function findRandom(Context $context): RuleEntity
    {
        // name and priority keep the list the same on every run
        $ids = $this->ruleRepository->searchIds(
            (new Criteria())->addSorting(new FieldSorting('name'), new FieldSorting('priority')),
            $context,
        )->getIds();

        $picked = $this->randomSelectorService->pickIds(array_map('strval', $ids), 1);

        return $this->ruleRepository->search(new Criteria($picked), $context)->getEntities()->first()
            ?? throw new \RuntimeException('the rule is gone');
    }
}
