<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Navigation;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * A navigation group whose case is itself a message, and implements no label contract.
 */
enum MessageShelf implements TranslatableInterface
{
    case Periodicals;

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('navigation.periodicals', [], 'fixtures-panels', $locale);
    }
}
