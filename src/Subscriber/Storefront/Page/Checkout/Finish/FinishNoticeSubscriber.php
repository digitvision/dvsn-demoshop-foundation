<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Subscriber\Storefront\Page\Checkout\Finish;

use Dvsn\DemoshopFoundation\Service\Checkout\CheckoutNoticeServiceInterface;
use Shopware\Storefront\Page\Checkout\Finish\CheckoutFinishPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * the demo notice on the page after the order
 */
class FinishNoticeSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly CheckoutNoticeServiceInterface $checkoutNoticeService,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CheckoutFinishPageLoadedEvent::class => 'onPageLoaded',
        ];
    }

    public function onPageLoaded(CheckoutFinishPageLoadedEvent $event): void
    {
        $this->checkoutNoticeService->addNotice($event->getRequest());
    }
}
