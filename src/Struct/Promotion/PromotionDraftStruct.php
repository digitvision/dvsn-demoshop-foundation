<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Struct\Promotion;

use Shopware\Core\Framework\Struct\Struct;

/**
 * a promotion with a code on the whole cart: its name, the code, the kind of the discount (percentage or absolute) and
 * its value
 */
class PromotionDraftStruct extends Struct
{
    public function __construct(
        protected string $name,
        protected string $code,
        protected string $discountType,
        protected float $value,
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getDiscountType(): string
    {
        return $this->discountType;
    }

    public function getValue(): float
    {
        return $this->value;
    }
}
