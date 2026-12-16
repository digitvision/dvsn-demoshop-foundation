<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit\Service\Checkout;

use Dvsn\DemoshopFoundation\Service\Checkout\CheckoutNoticeService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * the notice of the checkout: once per page, from its snippet, only with a session
 */
class CheckoutNoticeServiceTest extends TestCase
{
    public function testARequestWithSessionGetsTheTranslatedNotice(): void
    {
        $request = new Request();
        $session = new Session(new MockArraySessionStorage());
        $request->setSession($session);

        $this->service()->addNotice($request);

        static::assertSame(['translated dvsn-demoshop-foundation.home.demoshop-alert'], $session->getFlashBag()->get('danger'));
    }

    public function testARequestWithoutSessionGetsNothing(): void
    {
        $request = new Request();

        $this->service()->addNotice($request);

        static::assertFalse($request->hasSession());
    }

    private function service(): CheckoutNoticeService
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => 'translated ' . $id);

        return new CheckoutNoticeService($translator);
    }
}
