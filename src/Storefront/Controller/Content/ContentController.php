<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Storefront\Controller\Content;

use Dvsn\DemoshopFoundation\Storefront\Page\Content\ContentPageLoaderInterface;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * imprint and privacy policy, in german and in english, each under its own address
 */
#[Route(defaults: ['_routeScope' => ['storefront']])]
class ContentController extends StorefrontController
{
    private const TEMPLATES = '@Storefront/storefront/page/dvsn/demoshop-foundation/content/';

    public function __construct(
        private readonly ContentPageLoaderInterface $contentPageLoader,
    ) {
    }

    #[Route(
        path: '/imprint',
        name: 'frontend.dvsn.demoshop-foundation.content.imprint',
        options: ['seo' => true],
        defaults: ['_httpCache' => false],
        methods: ['GET'],
    )]
    public function imprint(Request $request, SalesChannelContext $salesChannelContext): Response
    {
        return $this->renderStorefront(
            self::TEMPLATES . 'imprint-en.html.twig',
            ['page' => $this->contentPageLoader->loadImprint($request, $salesChannelContext)],
        );
    }

    #[Route(
        path: '/privacy-policy',
        name: 'frontend.dvsn.demoshop-foundation.content.privacy-policy',
        options: ['seo' => true],
        defaults: ['_httpCache' => false],
        methods: ['GET'],
    )]
    public function privacyPolicy(Request $request, SalesChannelContext $salesChannelContext): Response
    {
        return $this->renderStorefront(
            self::TEMPLATES . 'privacy-policy-en.html.twig',
            ['page' => $this->contentPageLoader->loadPrivacyPolicy($request, $salesChannelContext)],
        );
    }

    #[Route(
        path: '/impressum',
        name: 'frontend.dvsn.demoshop-foundation.content.impressum',
        options: ['seo' => true],
        defaults: ['_httpCache' => false],
        methods: ['GET'],
    )]
    public function impressum(Request $request, SalesChannelContext $salesChannelContext): Response
    {
        return $this->renderStorefront(
            self::TEMPLATES . 'imprint-de.html.twig',
            ['page' => $this->contentPageLoader->loadImprint($request, $salesChannelContext)],
        );
    }

    #[Route(
        path: '/datenschutz',
        name: 'frontend.dvsn.demoshop-foundation.content.datenschutz',
        options: ['seo' => true],
        defaults: ['_httpCache' => false],
        methods: ['GET'],
    )]
    public function datenschutz(Request $request, SalesChannelContext $salesChannelContext): Response
    {
        return $this->renderStorefront(
            self::TEMPLATES . 'privacy-policy-de.html.twig',
            ['page' => $this->contentPageLoader->loadPrivacyPolicy($request, $salesChannelContext)],
        );
    }
}
