<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Http\Event\LogoutEvent;

final class InstallationSsoLogoutListener
{
    #[AsEventListener(dispatcher: 'security.event_dispatcher.staff')]
    public function onLogout(LogoutEvent $event): void
    {
        $event->setResponse(new RedirectResponse('https://sso.example.com/logout'));
    }
}

return InstallationSsoLogoutListener::class;
