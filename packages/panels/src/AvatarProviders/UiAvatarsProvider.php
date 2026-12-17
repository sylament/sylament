<?php

declare(strict_types=1);

namespace Sylament\Panels\AvatarProviders;

use LogicException;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\AvatarProviders\Contracts\AvatarProvider;
use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\ColorManager;
use Symfony\Component\Security\Core\User\UserInterface;

class UiAvatarsProvider implements AvatarProvider
{
    public function __construct(
        private readonly CurrentUser $currentUser,
        private readonly ColorManager $colors,
    ) {}

    public function get(object $record): string
    {
        if (! $record instanceof UserInterface) {
            throw new LogicException(sprintf('%s names an avatar only for a user: "%s" is not a %s.', self::class, $record::class, UserInterface::class));
        }

        $initials = array_map(
            static function (string $segment): string {
                // Skips leading punctuation (a "[SYSTEM] Admin" service account) so it never becomes an initial.
                $letters = preg_replace('/^[^\p{L}\p{N}]+/u', '', $segment) ?? '';

                return $letters !== '' ? mb_strtoupper(mb_substr($letters, 0, 1)) : '';
            },
            explode(' ', mb_trim($this->currentUser->getName($record))),
        );

        $background = Color::convertToHex($this->colors->getColor('gray')[950] ?? Color::Gray[950]);

        return 'https://ui-avatars.com/api/?name=' . urlencode(implode(' ', $initials)) . '&format=svg&color=FFFFFF&background=' . urlencode($background);
    }
}
