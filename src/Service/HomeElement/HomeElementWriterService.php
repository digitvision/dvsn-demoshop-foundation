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
use Dvsn\DemoshopFoundation\Service\HomeElement\Type\AlertTypeService;
use Dvsn\DemoshopFoundation\Service\HomeElement\Type\ContentTypeService;
use Dvsn\DemoshopFoundation\Service\HomeElement\Type\ProductsTypeService;
use Dvsn\DemoshopFoundation\Service\Lookup\LanguageLookupServiceInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

class HomeElementWriterService implements HomeElementWriterServiceInterface
{
    /**
     * @param EntityRepository<HomeElementCollection> $homeElementRepository
     */
    public function __construct(
        private readonly EntityRepository $homeElementRepository,
        private readonly LanguageLookupServiceInterface $languageLookupService,
    ) {
    }

    public function writeAlert(int $position, string $alertType, string $germanContent, string $englishContent, Context $context): void
    {
        $this->write(
            $position,
            AlertTypeService::NAME,
            ['type' => $alertType],
            ['content' => $germanContent],
            ['content' => $englishContent],
            $context,
        );
    }

    public function writeContent(int $position, string $germanContent, string $englishContent, Context $context): void
    {
        $this->write($position, ContentTypeService::NAME, [], ['content' => $germanContent], ['content' => $englishContent], $context);
    }

    public function writeProducts(int $position, array $productIds, Context $context): void
    {
        $this->write($position, ProductsTypeService::NAME, ['ids' => $productIds], [], [], $context);
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $germanPayload
     * @param array<string, mixed> $englishPayload
     */
    private function write(int $position, string $type, array $payload, array $germanPayload, array $englishPayload, Context $context): void
    {
        $languages = $this->languageLookupService->getPair($context);

        $this->homeElementRepository->create([[
            'id' => Uuid::randomHex(),
            'position' => $position,
            'type' => $type,
            'payload' => $payload,
            'translations' => [
                ['languageId' => $languages->getGermanId(), 'translatablePayload' => $germanPayload],
                ['languageId' => $languages->getEnglishId(), 'translatablePayload' => $englishPayload],
            ],
        ]], $context);
    }
}
