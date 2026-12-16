<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Integration\Subscriber;

use Dvsn\DemoshopFoundation\Tests\Integration\IntegrationTestCase;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPage;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPageLoadedEvent;
use Shopware\Storefront\Page\Checkout\Finish\CheckoutFinishPage;
use Shopware\Storefront\Page\Checkout\Finish\CheckoutFinishPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * the red notice on the confirm page and the finish page of the checkout
 */
class CheckoutNoticeTest extends IntegrationTestCase
{
    public function testTheConfirmPageGetsTheNotice(): void
    {
        $request = $this->requestWithSession();

        $this->dispatcher()->dispatch(new CheckoutConfirmPageLoadedEvent(new CheckoutConfirmPage(), $this->baseService()->getSalesChannelContext(), $request));

        $this->assertOneNotice($request);
    }

    public function testTheFinishPageGetsTheNotice(): void
    {
        $request = $this->requestWithSession();

        $this->dispatcher()->dispatch(new CheckoutFinishPageLoadedEvent(new CheckoutFinishPage(), $this->baseService()->getSalesChannelContext(), $request));

        $this->assertOneNotice($request);
    }

    public function testWithoutSessionNothingHappens(): void
    {
        $request = new Request();

        $this->dispatcher()->dispatch(new CheckoutConfirmPageLoadedEvent(new CheckoutConfirmPage(), $this->baseService()->getSalesChannelContext(), $request));

        static::assertFalse($request->hasSession());
    }

    private function assertOneNotice(Request $request): void
    {
        /** @var Session $session */
        $session = $request->getSession();
        $notices = $session->getFlashBag()->get('danger');

        static::assertCount(1, $notices);
        static::assertStringNotContainsString('dvsn-demoshop-foundation.', $notices[0]);
        static::assertStringContainsString('<strong>', $notices[0]);
    }

    private function requestWithSession(): Request
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    private function dispatcher(): EventDispatcherInterface
    {
        /** @var EventDispatcherInterface $dispatcher */
        $dispatcher = $this->container()->get('event_dispatcher');

        return $dispatcher;
    }
}
