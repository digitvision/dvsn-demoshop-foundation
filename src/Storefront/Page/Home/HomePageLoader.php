<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Storefront\Page\Home;

use Dvsn\DemoshopFoundation\Service\HomeElement\HomeElementLoaderServiceInterface;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Page\GenericPageLoaderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

class HomePageLoader implements HomePageLoaderInterface
{
    public const TITLE_SNIPPET = 'dvsn-demoshop-foundation.home.meta.title';

    public function __construct(
        private readonly GenericPageLoaderInterface $genericPageLoader,
        private readonly HomeElementLoaderServiceInterface $homeElementLoaderService,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function load(Request $request, SalesChannelContext $salesChannelContext): HomePage
    {
        $page = HomePage::createFrom($this->genericPageLoader->load($request, $salesChannelContext));
        $page->setElements($this->homeElementLoaderService->load($salesChannelContext));
        $page->getMetaInformation()?->setMetaTitle($this->translator->trans(self::TITLE_SNIPPET));

        return $page;
    }
}
