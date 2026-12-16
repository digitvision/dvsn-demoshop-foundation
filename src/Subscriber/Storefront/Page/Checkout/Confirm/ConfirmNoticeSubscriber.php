<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Subscriber\Storefront\Page\Checkout\Confirm;

use Dvsn\DemoshopFoundation\Service\Checkout\CheckoutNoticeServiceInterface;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * the demo notice on the page "complete order"
 */
class ConfirmNoticeSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly CheckoutNoticeServiceInterface $checkoutNoticeService,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CheckoutConfirmPageLoadedEvent::class => 'onPageLoaded',
        ];
    }

    public function onPageLoaded(CheckoutConfirmPageLoadedEvent $event): void
    {
        $this->checkoutNoticeService->addNotice($event->getRequest());
    }
}
