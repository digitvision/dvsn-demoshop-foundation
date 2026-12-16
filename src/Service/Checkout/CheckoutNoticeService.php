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
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class CheckoutNoticeService implements CheckoutNoticeServiceInterface
{
    public const SNIPPET = 'dvsn-demoshop-foundation.home.demoshop-alert';

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function addNotice(Request $request): void
    {
        if (!$request->hasSession(true)) {
            return;
        }

        $session = $request->getSession();
        if (!$session instanceof FlashBagAwareSessionInterface) {
            return;
        }

        $session->getFlashBag()->add('danger', $this->translator->trans(self::SNIPPET));
    }
}
