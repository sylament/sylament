<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Forms;

use Sylament\Forms\Components\Repeater;

/**
 * A repeater whose three templates are its own, as an application's subclass declares them.
 */
class TemplatedRepeater extends Repeater
{
    public const string TEMPLATE = '@Fixtures/forms/TemplatedRepeater.html.twig';

    public const string SIMPLE_TEMPLATE = '@Fixtures/forms/TemplatedRepeater.html.twig';

    public const string TABLE_TEMPLATE = '@Fixtures/forms/TemplatedRepeater.html.twig';
}
