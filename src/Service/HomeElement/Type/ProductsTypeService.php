<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\HomeElement\Type;

use Dvsn\DemoshopFoundation\Core\Content\HomeElement\HomeElementEntity;
use Dvsn\DemoshopFoundation\Struct\HomeElement\ElementProductsStruct;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

/**
 * a list of products as in a listing of the storefront, without sorting and paging
 */
class ProductsTypeService extends AbstractHomeElementTypeService
{
    public const NAME = 'products';

    /**
     * the name of the extension of the element the template reads the products from
     */
    public const EXTENSION = 'products';

    /**
     * @param SalesChannelRepository<SalesChannelProductCollection> $salesChannelProductRepository
     */
    public function __construct(
        private readonly SalesChannelRepository $salesChannelProductRepository,
    ) {
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function prepare(HomeElementEntity $element, SalesChannelContext $salesChannelContext): void
    {
        $this->applyDefaults($element, ['ids' => [], 'listingColumns' => 'col-sm-6 col-lg-4 col-xl-3', 'boxLayout' => 'standard'], []);

        /** @var list<string> $ids */
        $ids = $element->getPayload()['ids'];

        $element->addExtension(
            self::EXTENSION,
            new ElementProductsStruct($this->salesChannelProductRepository->search(new Criteria($ids), $salesChannelContext)),
        );
    }
}
