<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components;

use Closure;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Concerns\EntanglesStateWithSingularRelationship;
use Sylament\Schemas\Components\Contracts\CanEntangleWithSingularRelationships;
use Sylament\Schemas\Schema;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

class Group extends Component implements CanEntangleWithSingularRelationships
{
    use EntanglesStateWithSingularRelationship;

    protected string $template = '@SylamentSchemas/partials/Group/index.html.twig';

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $schema
     */
    public static function make(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $schema = []): static
    {
        $group = static::newInstance();

        $group->components($schema);

        $group->configure();

        return $group;
    }
}
