<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Struct\Catalog;

use Shopware\Core\Framework\Struct\Struct;

/**
 * a category to create: its names and where it goes; without parent and predecessor it goes after the last category
 * of the main navigation
 */
class CategoryDraftStruct extends Struct
{
    public function __construct(
        protected string $germanName,
        protected string $englishName,
        protected ?string $parentId = null,
        protected ?string $afterCategoryId = null,
    ) {
    }

    public function getGermanName(): string
    {
        return $this->germanName;
    }

    public function getEnglishName(): string
    {
        return $this->englishName;
    }

    public function getParentId(): ?string
    {
        return $this->parentId;
    }

    public function getAfterCategoryId(): ?string
    {
        return $this->afterCategoryId;
    }
}
