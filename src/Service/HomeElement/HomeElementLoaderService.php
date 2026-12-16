<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\HomeElement;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

class HomeElementLoaderService implements HomeElementLoaderServiceInterface
{
    /**
     * @param EntityRepository<HomeElementCollection> $homeElementRepository
     */
    public function __construct(
        private readonly EntityRepository $homeElementRepository,
        private readonly HomeElementTypeRegistryServiceInterface $homeElementTypeRegistryService,
    ) {
    }

    public function load(SalesChannelContext $salesChannelContext): HomeElementCollection
    {
        $elements = $this->homeElementRepository->search(
            (new Criteria())->addSorting(new FieldSorting('position')),
            $salesChannelContext->getContext(),
        )->getEntities();

        foreach ($elements as $element) {
            $this->homeElementTypeRegistryService->get($element->getType())->prepare($element, $salesChannelContext);
        }

        return $elements;
    }
}
