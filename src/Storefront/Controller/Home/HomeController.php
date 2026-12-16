<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Storefront\Controller\Home;

use Dvsn\DemoshopFoundation\Storefront\Page\Home\HomePageLoaderInterface;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * the start page of the demo shop; it takes the name of the start page of shopware and replaces it
 */
#[Route(defaults: ['_routeScope' => ['storefront']])]
class HomeController extends StorefrontController
{
    public function __construct(
        private readonly HomePageLoaderInterface $homePageLoader,
    ) {
    }

    #[Route(
        path: '/',
        name: 'frontend.home.page',
        options: ['seo' => true],
        defaults: ['_httpCache' => false],
        methods: ['GET'],
    )]
    public function index(Request $request, SalesChannelContext $salesChannelContext): Response
    {
        return $this->renderStorefront('@Storefront/storefront/page/dvsn/demoshop-foundation/home/index.html.twig', [
            'page' => $this->homePageLoader->load($request, $salesChannelContext),
        ]);
    }
}
