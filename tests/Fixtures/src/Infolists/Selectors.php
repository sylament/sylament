<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

/**
 * The markup infolists' entry wrapper gives a test to find: its root, and the root of one whose label stands beside its
 * content, its label column and its content column by the `sy-in-` class the stylesheet lays each out by; the label by
 * its role, in view and out of it; the element that holds what the entry shows, whatever its tag; and the parts of a
 * text entry: its values, placeholder, affixes, limit message and the looks its stylesheet gives them.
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

    public const string TEXT_ITEM = '.sy-in-text-item';

    public const string PLACEHOLDER = '.sy-in-placeholder';

    public const string BULLETED = '.sy-in-text.sy-bulleted';

    public const string LIMIT_MESSAGE = '.sy-in-text-list-limited-message';

    /**
     * The look of long rich text, which the stylesheet gives a value by this class alone.
     */
    public const string PROSE = '.sy-prose';

    /**
     * Figures in columns of equal width.
     */
    public const string NUMERIC = '.sy-in-text.sy-numeric';

    public const string AFFIX = '.sy-in-text-affix';

    public const string PREFIX_AFFIX = self::AFFIX . ':first-child';

    public const string SUFFIX_AFFIX = self::AFFIX . ':last-child';

    public const string AFFIXED_CONTENT = '.sy-in-text-affixed-content';

    /**
     * The end of a selector that names the element holding what the entry shows by its tag or its own attributes first.
     */
    public static function content(string $attributes = ''): string
    {
        return ".sy-in-entry-content{$attributes}";
    }
}
