<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\Tax\TaxCollection;
use Shopware\Core\System\Tax\TaxEntity;

class TaxLookupService implements TaxLookupServiceInterface
{
    /**
     * @param EntityRepository<TaxCollection> $taxRepository
     */
    public function __construct(
        private readonly EntityRepository $taxRepository,
    ) {
    }

    public function getFirst(Context $context): TaxEntity
    {
        return $this->taxRepository->search(
            (new Criteria())
                ->addSorting(new FieldSorting('position'), new FieldSorting('id'))
                ->setLimit(1),
            $context,
        )->getEntities()->first() ?? throw new \RuntimeException('the shop has no tax rate');
    }
}
