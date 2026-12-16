<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Catalog;

use Dvsn\DemoshopFoundation\Service\Defaults\TshirtVariants;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Property\Aggregate\PropertyGroupOption\PropertyGroupOptionCollection;
use Shopware\Core\Content\Property\PropertyGroupCollection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsAnyFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Uuid\Uuid;

class VariantCreatorService implements VariantCreatorServiceInterface
{
    /**
     * @param EntityRepository<ProductCollection> $productRepository
     * @param EntityRepository<PropertyGroupCollection> $propertyGroupRepository
     * @param EntityRepository<PropertyGroupOptionCollection> $propertyGroupOptionRepository
     */
    public function __construct(
        private readonly EntityRepository $productRepository,
        private readonly EntityRepository $propertyGroupRepository,
        private readonly EntityRepository $propertyGroupOptionRepository,
        private readonly MediaCreatorServiceInterface $mediaCreatorService,
    ) {
    }

    public function addTshirtColours(Context $context): void
    {
        $parent = $this->getParent($context);

        if ($parent->getChildCount() > TshirtVariants::DEMO_VARIANT_COUNT) {
            return;
        }

        $mediaIds = [];
        foreach (TshirtVariants::PICTURES as $colour => $fileName) {
            $mediaIds[$colour] = $this->mediaCreatorService->createFromPicture($fileName, $context);
        }

        $optionIds = $this->createColours($context);
        $this->correctColourValues($context);
        $this->createVariants($parent->getId(), $optionIds, $context);
        $this->productRepository->update([[
            'id' => $parent->getId(),
            'configuratorSettings' => array_map(
                static fn (string $colour): array => ['id' => Uuid::randomHex(), 'optionId' => $optionIds[$colour], 'mediaId' => $mediaIds[$colour]],
                array_keys(TshirtVariants::NEW_COLOURS),
            ),
        ]], $context);
        $this->setCovers($parent->getId(), $mediaIds, $context);
    }

    private function getParent(Context $context): ProductEntity
    {
        return $this->productRepository->search(
            (new Criteria())->addFilter(new EqualsFilter('productNumber', TshirtVariants::PARENT_NUMBER)),
            $context,
        )->getEntities()->first() ?? throw new \RuntimeException('the shop has no t-shirt ' . TshirtVariants::PARENT_NUMBER);
    }

    /**
     * the new options of the colour group, by colour
     *
     * @return array<string, string>
     */
    private function createColours(Context $context): array
    {
        $groupId = $this->propertyGroupRepository->searchIds(
            (new Criteria())
                ->addFilter(new EqualsFilter('displayType', 'color'))
                ->addSorting(new FieldSorting('createdAt'), new FieldSorting('id'))
                ->setLimit(1),
            $context,
        )->firstId() ?? throw new \RuntimeException('the shop has no colour group');

        $ids = [];
        $options = [];
        foreach (TshirtVariants::NEW_COLOURS as $colour => $data) {
            $ids[$colour] = Uuid::randomHex();
            $options[] = [
                'id' => $ids[$colour],
                'groupId' => $groupId,
                'colorHexCode' => $data['hex'],
                'name' => ['de-DE' => $data['de-DE'], 'en-GB' => $data['en-GB']],
            ];
        }
        $this->propertyGroupOptionRepository->create($options, $context);

        return $ids;
    }

    private function correctColourValues(Context $context): void
    {
        $options = $this->propertyGroupOptionRepository->search(
            (new Criteria())->addFilter(new EqualsAnyFilter('colorHexCode', array_keys(TshirtVariants::COLOUR_VALUES))),
            $context,
        )->getEntities();

        $updates = [];
        foreach ($options as $option) {
            $updates[] = ['id' => $option->getId(), 'colorHexCode' => TshirtVariants::COLOUR_VALUES[(string) $option->getColorHexCode()]];
        }

        if ($updates !== []) {
            $this->propertyGroupOptionRepository->update($updates, $context);
        }
    }

    /**
     * @param array<string, string> $colourIds
     */
    private function createVariants(string $parentId, array $colourIds, Context $context): void
    {
        $variants = [];
        foreach (TshirtVariants::NEW_VARIANTS as $number => $variant) {
            $variants[] = [
                'id' => Uuid::randomHex(),
                'parentId' => $parentId,
                'productNumber' => $number,
                'stock' => 0,
                'options' => [
                    ['id' => $colourIds[$variant['colour']]],
                    ['id' => $this->getOptionId($variant['size'], $context)],
                ],
            ];
        }

        $this->productRepository->create($variants, $context);
    }

    private function getOptionId(string $name, Context $context): string
    {
        return $this->propertyGroupOptionRepository->searchIds(
            (new Criteria())->addFilter(new EqualsFilter('name', $name))->setLimit(1),
            $context,
        )->firstId() ?? throw new \RuntimeException('the shop has no option ' . $name);
    }

    /**
     * @param array<string, string> $mediaIds
     */
    private function setCovers(string $parentId, array $mediaIds, Context $context): void
    {
        $children = $this->productRepository->search(
            (new Criteria())->addFilter(new EqualsFilter('parentId', $parentId)),
            $context,
        )->getEntities();

        $updates = [];
        foreach ($children as $child) {
            $colour = TshirtVariants::COVERS[(string) $child->getProductNumber()] ?? null;
            if ($colour === null) {
                continue;
            }

            // the id of the picture of a variant follows from its number, so it is the same in every shop
            $productMediaId = md5((string) $child->getProductNumber());
            $updates[] = [
                'id' => $child->getId(),
                'media' => [['id' => $productMediaId, 'mediaId' => $mediaIds[$colour], 'position' => 0]],
                'coverId' => $productMediaId,
            ];
        }

        $this->productRepository->upsert($updates, $context);
    }
}
