<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Notifications;

use Sylament\Notifications\Notification;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * A `Notification` subclass with no setUp(); the `decorated_components` environment decorates `Notification` with it.
 */
#[Exclude]
final class DecoratedNotification extends Notification {}
