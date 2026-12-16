<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Service\Checkout;

use Symfony\Component\HttpFoundation\Request;

interface CheckoutNoticeServiceInterface
{
    /**
     * the red notice that the shop is a demo, as a message of the session; a request without session gets none
     */
    public function addNotice(Request $request): void;
}
