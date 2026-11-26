<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Schemas\Components\Html;

/**
 * An `Html` subclass whose `setUp()` appends "setUp" to the content, so a test reads where it ran among the configuration closures.
 */
final class SetUpHtml extends Html
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->content("{$this->getContent()} setUp");
    }
}
