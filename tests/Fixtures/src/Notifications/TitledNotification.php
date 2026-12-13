<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Notifications;

use Sylament\Notifications\Notification;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * A `Notification` subclass whose setUp() titles and colours it; a test builds it by hand.
 */
#[Exclude]
final class TitledNotification extends Notification
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->title('From setUp')->color('danger');
    }
}
