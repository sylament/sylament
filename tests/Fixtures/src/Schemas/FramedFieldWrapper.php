<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Sylament\Schemas\Components\Component;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * A field wrapper an application registers and names through `fieldWrapperView()`, taking the wrapper contract's
 * `field`, `labelAsHeading` and `inlineLabelVerticalAlignment` props and printing its `content` slot inside a marked frame.
 */
#[AsTwigComponent(name: 'Schemas:FramedFieldWrapper', template: '@Fixtures/schemas/FramedFieldWrapper.html.twig')]
final class FramedFieldWrapper
{
    public ?Component $field = null;

    public bool $labelAsHeading = false;

    public string $inlineLabelVerticalAlignment = 'start';
}
