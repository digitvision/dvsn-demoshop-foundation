<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Struct\Lookup;

use Shopware\Core\Framework\Struct\Struct;

/**
 * the two languages of a demo shop: german at the root of the storefront, english under /en
 */
class LanguagePairStruct extends Struct
{
    public function __construct(
        protected string $germanId,
        protected string $englishId,
    ) {
    }

    public function getGermanId(): string
    {
        return $this->germanId;
    }

    public function getEnglishId(): string
    {
        return $this->englishId;
    }
}
