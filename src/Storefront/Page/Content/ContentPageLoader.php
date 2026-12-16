<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Storefront\Page\Content;

use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Page\GenericPageLoaderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * the legal pages: the frame of the storefront and the title; the text is part of their templates
 */
class ContentPageLoader implements ContentPageLoaderInterface
{
    public const IMPRINT_TITLE_SNIPPET = 'dvsn-demoshop-foundation.content.imprint.meta.title';

    public const PRIVACY_POLICY_TITLE_SNIPPET = 'dvsn-demoshop-foundation.content.privacy-policy.meta.title';

    public function __construct(
        private readonly GenericPageLoaderInterface $genericPageLoader,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function loadImprint(Request $request, SalesChannelContext $salesChannelContext): ImprintPage
    {
        $page = ImprintPage::createFrom($this->genericPageLoader->load($request, $salesChannelContext));
        $page->getMetaInformation()?->setMetaTitle($this->translator->trans(self::IMPRINT_TITLE_SNIPPET));

        return $page;
    }

    public function loadPrivacyPolicy(Request $request, SalesChannelContext $salesChannelContext): PrivacyPolicyPage
    {
        $page = PrivacyPolicyPage::createFrom($this->genericPageLoader->load($request, $salesChannelContext));
        $page->getMetaInformation()?->setMetaTitle($this->translator->trans(self::PRIVACY_POLICY_TITLE_SNIPPET));

        return $page;
    }
}
