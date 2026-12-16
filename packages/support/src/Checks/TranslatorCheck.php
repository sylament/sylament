<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @internal
 */
readonly class TranslatorCheck implements Check
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {}

    public function getSubject(): string
    {
        return 'framework.translator';
    }

    public function check(CheckContext $context): iterable
    {
        if ($this->translator instanceof IdentityTranslator) {
            yield new Finding(
                Severity::Error,
                "The translator is Symfony's IdentityTranslator, which returns every id unchanged, so each Sylament text renders as its key, since the English text lives only in its catalogues.",
                'Remove `framework.translator: false` from config/packages/framework.yaml, or set `framework.translator` to its default, which registers the translator that reads the catalogues.',
            );
        }
    }
}
