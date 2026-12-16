<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Lookup;

use Dvsn\DemoshopFoundation\Struct\Lookup\LanguagePairStruct;
use Shopware\Core\Framework\Context;

interface LanguageLookupServiceInterface
{
    /**
     * the languages with the locales de-DE and en-GB; a shop without one of them stops the caller
     */
    public function getPair(Context $context): LanguagePairStruct;
}
