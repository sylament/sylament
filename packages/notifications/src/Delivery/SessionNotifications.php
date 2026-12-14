<?php

declare(strict_types=1);

namespace Sylament\Notifications\Delivery;

use LogicException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;

/**
 * @internal the flash-bag store behind session delivery
 */
class SessionNotifications
{
    public const string BAG_NAME = 'sylament_notifications';

    public const string KEY = 'notifications';

    public function __construct(
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @param array<string, mixed> $notification
     */
    public function push(array $notification): void
    {
        $this->getFlashBag()->add(self::KEY, $notification);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pull(): array
    {
        $request = $this->requestStack->getCurrentRequest();

        if (!$request instanceof Request || ! $request->hasSession()) {
            return [];
        }

        // A session with no cookie and no id is new, so it holds no notifications and needs no start.
        if ((! $request->hasSession(true) || $request->getSession()->getId() === '') && ! $request->hasPreviousSession()) {
            return [];
        }

        if ($request->attributes->getBoolean('_stateless')) {
            return [];
        }

        $notifications = [];

        foreach ($this->getFlashBag()->get(self::KEY) as $notification) {
            $entry = $this->toEntry($notification);

            if ($entry !== null) {
                $notifications[] = $entry;
            }
        }

        return $notifications;
    }

    /**
     * @return array<string, mixed>|null null when the flash entry is not a string-keyed array
     */
    private function toEntry(mixed $notification): ?array
    {
        if (! is_array($notification)) {
            return null;
        }

        $entry = [];

        foreach ($notification as $key => $value) {
            if (! is_string($key)) {
                return null;
            }

            $entry[$key] = $value;
        }

        return $entry;
    }

    private function getFlashBag(): FlashBagInterface
    {
        $bag = $this->requestStack->getSession()->getBag(self::BAG_NAME);

        if (! $bag instanceof FlashBagInterface) {
            throw new LogicException(sprintf('Notifications need the session bag "%s" to be a flash bag, got "%s".', self::BAG_NAME, $bag::class));
        }

        return $bag;
    }
}
