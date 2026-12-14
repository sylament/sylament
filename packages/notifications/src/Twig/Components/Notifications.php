<?php

declare(strict_types=1);

namespace Sylament\Notifications\Twig\Components;

use InvalidArgumentException;
use Sylament\Notifications\Delivery\SessionNotifications;
use Sylament\Notifications\Notification;
use Sylament\Support\Enums\Alignment;
use Sylament\Support\Enums\VerticalAlignment;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent(
    name: 'SylamentNotifications:Notifications',
    template: '@SylamentNotifications/components/Notifications/index.html.twig',
)]
class Notifications
{
    public static Alignment $alignment = Alignment::Right;

    public static VerticalAlignment $verticalAlignment = VerticalAlignment::Start;

    /** @internal the tag's alignment prop, which wins over the static */
    protected ?Alignment $alignmentOverride = null;

    /** @internal the tag's vertical alignment prop, which wins over the static */
    protected ?VerticalAlignment $verticalAlignmentOverride = null;

    public function __construct(
        private readonly SessionNotifications $sessionNotifications,
    ) {}

    public function mount(Alignment|string|null $alignment = null, VerticalAlignment|string|null $verticalAlignment = null): void
    {
        if ($alignment !== null) {
            $alignment = $alignment instanceof Alignment ? $alignment : Alignment::from($alignment);

            if (in_array($alignment, [Alignment::Justify, Alignment::Between], true)) {
                throw new InvalidArgumentException(sprintf('The notifications stack is placed by start, left, center, end or right, got "%s".', $alignment->value));
            }

            $this->alignmentOverride = $alignment;
        }

        if ($verticalAlignment !== null) {
            $this->verticalAlignmentOverride = $verticalAlignment instanceof VerticalAlignment ? $verticalAlignment : VerticalAlignment::from($verticalAlignment);
        }
    }

    public static function alignment(Alignment $alignment): void
    {
        static::$alignment = $alignment;
    }

    public static function verticalAlignment(VerticalAlignment $alignment): void
    {
        static::$verticalAlignment = $alignment;
    }

    public function getAlignment(): Alignment
    {
        return $this->alignmentOverride ?? static::$alignment;
    }

    public function getVerticalAlignment(): VerticalAlignment
    {
        return $this->verticalAlignmentOverride ?? static::$verticalAlignment;
    }

    /**
     * @return list<Notification>
     */
    public function getFlashed(): array
    {
        return array_map(Notification::fromArray(...), $this->sessionNotifications->pull());
    }
}
