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
 * a product to create; what is null gets the default: a random picture of another product, the storefront, the
 * standard tax rate and the visibility everywhere
 */
class ProductDraftStruct extends Struct
{
    public function __construct(
        protected string $germanName,
        protected string $englishName,
        protected string $number,
        protected float $netPrice,
        protected float $grossPrice,
        protected string $categoryId,
        protected ?string $mediaId = null,
        protected ?string $salesChannelId = null,
        protected ?string $taxId = null,
        protected ?int $visibility = null,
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

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getNetPrice(): float
    {
        return $this->netPrice;
    }

    public function getGrossPrice(): float
    {
        return $this->grossPrice;
    }

    public function getCategoryId(): string
    {
        return $this->categoryId;
    }

    public function getMediaId(): ?string
    {
        return $this->mediaId;
    }

    public function getSalesChannelId(): ?string
    {
        return $this->salesChannelId;
    }

    public function getTaxId(): ?string
    {
        return $this->taxId;
    }

    public function getVisibility(): ?int
    {
        return $this->visibility;
    }
}
