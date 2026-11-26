<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Schemas\Components\Html;

/**
 * An `Html` subclass that adds nothing, so a test can tell what reaches a subclass from what `Html` itself gets.
 */
final class ExtendedHtml extends Html
{
}
