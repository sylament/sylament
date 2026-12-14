<?php

declare(strict_types=1);

namespace Sylament\Notifications\Delivery;

use Symfony\Component\HttpFoundation\Session\Flash\FlashBag;
use Symfony\Component\HttpFoundation\Session\SessionFactoryInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * @internal registers the notifications' flash bag on every session the application creates
 */
class NotificationsSessionFactory implements SessionFactoryInterface
{
    public function __construct(
        private readonly SessionFactoryInterface $inner,
    ) {}

    public function createSession(): SessionInterface
    {
        $session = $this->inner->createSession();
        $bag = new FlashBag('_sylament_notifications');
        $bag->setName(SessionNotifications::BAG_NAME);

        $session->registerBag($bag);

        return $session;
    }
}
