<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components;

use Closure;
use Sylament\Schemas\Components\Concerns\CanBeMarkedAsRequired;
use Sylament\Schemas\Components\Concerns\EntanglesStateWithSingularRelationship;
use Sylament\Schemas\Components\Concerns\HasLabel;
use Sylament\Schemas\Components\Contracts\CanEntangleWithSingularRelationships;
use Sylament\Support\Components\Concerns\CanBeContained;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

class Fieldset extends Component implements CanEntangleWithSingularRelationships
{
    use CanBeContained;
    use CanBeMarkedAsRequired;
    use EntanglesStateWithSingularRelationship;
    use HasLabel;

    protected string $template = '@SylamentSchemas/partials/Fieldset/index.html.twig';

    public static function make(string|Markup|Template|TranslatableInterface|Closure|null $label = null): static
    {
        $fieldset = static::newInstance();

        $fieldset->label($label);

        $fieldset->configure();

        return $fieldset;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->columns(2);
    }

    public function isRequired(): bool
    {
        return false;
    }
}
