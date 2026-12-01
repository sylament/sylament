<?php

declare(strict_types=1);

namespace Sylament\Website\Session;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpFoundation\Session\Storage\SessionStorageFactoryInterface;
use Symfony\Component\HttpFoundation\Session\Storage\SessionStorageInterface;

/**
 * A session that lives for one request and is never stored: a notification sent in a live
 * action reaches the same response's notifications host, and nothing outlasts it.
 */
final readonly class InMemorySessionStorageFactory implements SessionStorageFactoryInterface
{
    public function createStorage(?Request $request): SessionStorageInterface
    {
        return new MockArraySessionStorage();
    }
}
