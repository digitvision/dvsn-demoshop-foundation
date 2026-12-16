<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Shopware\Core\Content\ProductStream\ProductStreamCollection;
use Shopware\Core\Content\ProductStream\ProductStreamEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;

class ProductStreamCreatorService implements ProductStreamCreatorServiceInterface
{
    /**
     * @param EntityRepository<ProductStreamCollection> $productStreamRepository
     */
    public function __construct(
        private readonly EntityRepository $productStreamRepository,
    ) {
    }

    public function createAllProducts(Context $context): ProductStreamEntity
    {
        $id = Uuid::randomHex();
        $or = Uuid::randomHex();
        $and = Uuid::randomHex();

        // the filter tree the administration builds for "active is yes": an or around an and around the condition
        $this->productStreamRepository->create([[
            'id' => $id,
            'name' => [
                'de-DE' => 'Alle Produkte',
                'en-GB' => 'All products',
            ],
            'filters' => [
                ['id' => $or, 'type' => 'multi', 'field' => null, 'operator' => 'OR', 'value' => null, 'position' => 0],
                ['id' => $and, 'parentId' => $or, 'type' => 'multi', 'field' => null, 'operator' => 'AND', 'value' => null, 'position' => 0],
                ['id' => Uuid::randomHex(), 'parentId' => $and, 'type' => 'equals', 'field' => 'active', 'operator' => null, 'value' => '1', 'position' => 0],
            ],
        ]], $context);

        return $this->productStreamRepository->search(new Criteria([$id]), $context)->getEntities()->first()
            ?? throw new \RuntimeException('the product group "all products" was not created');
    }
}
