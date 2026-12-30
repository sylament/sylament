<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

/**
 * The markup infolists' entry wrapper gives a test to find: its root, and the root of one whose label stands beside its
 * content, its label column and its content column by the `sy-in-` class the stylesheet lays each out by; the label by
 * its role, in view and out of it; and the element that holds what the entry shows, whatever its tag.
 */
final class Selectors
{
    public const string ENTRY = '.sy-in-entry';

    public const string INLINE_LABEL = '.sy-in-entry-has-inline-label';

    public const string LABEL_COLUMN = '.sy-in-entry-label-col';

    public const string LABEL = self::LABEL_COLUMN . ' [role="term"]';

    public const string HIDDEN_LABEL = '[role="term"]' . SupportSelectors::SCREEN_READER_ONLY;

    public const string CONTENT_COLUMN = '.sy-in-entry-content-col';

    public const string CONTENT = '[role="definition"] .sy-in-entry-content';

    /**
     * The end of a selector that names the element holding what the entry shows by its tag or its own attributes first.
     */
    public static function content(string $attributes = ''): string
    {
        return ".sy-in-entry-content{$attributes}";
    }
}
