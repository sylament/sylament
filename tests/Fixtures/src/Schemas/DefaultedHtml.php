<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Schemas\Components\Html;

/**
 * An `Html` only `SylamentSupportBundleTest` renders, so the default `HtmlDefaults` registers for it reaches no other test.
 */
final class DefaultedHtml extends Html
{
}
