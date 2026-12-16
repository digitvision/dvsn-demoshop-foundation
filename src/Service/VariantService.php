<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service;

use Dvsn\DemoshopFoundation\Service\Catalog\VariantCreatorServiceInterface;
use Shopware\Core\Framework\Context;

/**
 * the service the seed scripts call for the t-shirt of the demo data; its signature is a contract with those scripts
 * (FixtureApiContractTest)
 */
class VariantService
{
    public function __construct(
        private readonly VariantCreatorServiceInterface $variantCreatorService,
    ) {
    }

    public function updateTshirt(): void
    {
        $this->variantCreatorService->addTshirtColours(Context::createCLIContext());
    }
}
