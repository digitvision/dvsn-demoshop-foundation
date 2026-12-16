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
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\Language\LanguageCollection;

class LanguageLookupService implements LanguageLookupServiceInterface
{
    /**
     * @param EntityRepository<LanguageCollection> $languageRepository
     */
    public function __construct(
        private readonly EntityRepository $languageRepository,
    ) {
    }

    public function getPair(Context $context): LanguagePairStruct
    {
        return new LanguagePairStruct(
            $this->getIdOf('de-DE', $context),
            $this->getIdOf('en-GB', $context),
        );
    }

    private function getIdOf(string $locale, Context $context): string
    {
        return $this->languageRepository->searchIds(
            (new Criteria())
                ->addFilter(new EqualsFilter('locale.code', $locale))
                ->setLimit(1),
            $context,
        )->firstId() ?? throw new \RuntimeException('the shop has no language with the locale ' . $locale);
    }
}
