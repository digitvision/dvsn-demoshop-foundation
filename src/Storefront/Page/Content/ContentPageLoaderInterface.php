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
use Symfony\Component\HttpFoundation\Request;

interface ContentPageLoaderInterface
{
    public function loadImprint(Request $request, SalesChannelContext $salesChannelContext): ImprintPage;

    public function loadPrivacyPolicy(Request $request, SalesChannelContext $salesChannelContext): PrivacyPolicyPage;
}
