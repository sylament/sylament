<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components;

use Closure;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Concerns\CanBeAside;
use Sylament\Schemas\Components\Concerns\CanBeCollapsed;
use Sylament\Schemas\Components\Concerns\CanBeCompact;
use Sylament\Schemas\Components\Concerns\CanBeDivided;
use Sylament\Schemas\Components\Concerns\CanBeSecondary;
use Sylament\Schemas\Components\Concerns\EntanglesStateWithSingularRelationship;
use Sylament\Schemas\Components\Concerns\HasContentBefore;
use Sylament\Schemas\Components\Concerns\HasDescription;
use Sylament\Schemas\Components\Concerns\HasFooterActions;
use Sylament\Schemas\Components\Concerns\HasHeaderActions;
use Sylament\Schemas\Components\Concerns\HasHeading;
use Sylament\Schemas\Components\Concerns\HasLabel;
use Sylament\Schemas\Components\Contracts\CanEntangleWithSingularRelationships;
use Sylament\Schemas\Schema;
use Sylament\Support\Components\Concerns\CanBeContained;
use Sylament\Support\Components\Concerns\HasIcon;
use Sylament\Support\Components\Concerns\HasIconColor;
use Sylament\Support\Components\Concerns\HasIconSize;
use Sylament\Support\Enums\Alignment;
use Sylament\Support\Enums\Size;
use Sylament\Support\Twig\Template;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

class Section extends Component implements CanEntangleWithSingularRelationships
{
    use CanBeAside;
    use CanBeCollapsed;
    use CanBeCompact;
    use CanBeContained;
    use CanBeDivided;
    use CanBeSecondary;
    use EntanglesStateWithSingularRelationship;
    use HasContentBefore;
    use HasDescription;
    use HasFooterActions;
    use HasHeaderActions;
    use HasHeading;
    use HasIcon;
    use HasIconColor;
    use HasIconSize;
    use HasLabel;

    public const string AFTER_HEADER_SCHEMA_KEY = 'after_header';

    public const string FOOTER_SCHEMA_KEY = 'footer';

    public const string BEFORE_LABEL_SCHEMA_KEY = 'before_label';

    public const string AFTER_LABEL_SCHEMA_KEY = 'after_label';

    public const string ABOVE_CONTENT_SCHEMA_KEY = 'above_content';

    public const string BELOW_CONTENT_SCHEMA_KEY = 'below_content';

    protected string $template = '@SylamentSchemas/partials/Section/index.html.twig';

    public static function make(string|Markup|Template|TranslatableInterface|Closure|null $heading = null): static
    {
        $section = static::newInstance();

        $section->heading($heading);

        $section->configure();

        return $section;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->key(function (Section $component): ?string {
            $heading = $component->getHeading();

            if (blank($heading)) {
                return null;
            }

            return new AsciiSlugger()->slug((string) $heading)->lower()->toString() . '::section';
        }, isInheritable: false);

        $this->fixedChildComponents(fn(Section $component): array => $component->getHeaderActions(), static::AFTER_HEADER_SCHEMA_KEY);
        $this->fixedChildComponents(fn(Section $component): Schema => match ($component->getFooterActionsAlignment()) {
            Alignment::End, Alignment::Right => Schema::end($component->getFooterActions()),
            Alignment::Center => Schema::center($component->getFooterActions()),
            Alignment::Between, Alignment::Justify => Schema::between($component->getFooterActions()),
            default => Schema::start($component->getFooterActions()),
        }, static::FOOTER_SCHEMA_KEY);
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function afterHeader(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::AFTER_HEADER_SCHEMA_KEY);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function footer(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::FOOTER_SCHEMA_KEY);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function beforeLabel(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::BEFORE_LABEL_SCHEMA_KEY);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function afterLabel(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::AFTER_LABEL_SCHEMA_KEY);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function aboveContent(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::ABOVE_CONTENT_SCHEMA_KEY);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function belowContent(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::BELOW_CONTENT_SCHEMA_KEY);

        return $this;
    }

    protected function makeChildSchema(string $key): Schema
    {
        $schema = parent::makeChildSchema($key);

        if (in_array($key, [static::AFTER_HEADER_SCHEMA_KEY, static::AFTER_LABEL_SCHEMA_KEY], true)) {
            $schema->alignEnd();
        }

        return $schema;
    }

    protected function configureChildSchema(Schema $schema, string $key): Schema
    {
        $schema = parent::configureChildSchema($schema, $key);

        if (in_array($key, [
            static::AFTER_HEADER_SCHEMA_KEY,
            static::FOOTER_SCHEMA_KEY,
            static::BEFORE_LABEL_SCHEMA_KEY,
            static::AFTER_LABEL_SCHEMA_KEY,
            static::ABOVE_CONTENT_SCHEMA_KEY,
            static::BELOW_CONTENT_SCHEMA_KEY,
        ], true)) {
            $schema
                ->inline()
                ->embeddedInParentComponent();
        }

        if (in_array($key, [
            static::BEFORE_LABEL_SCHEMA_KEY,
            static::AFTER_LABEL_SCHEMA_KEY,
            static::ABOVE_CONTENT_SCHEMA_KEY,
            static::BELOW_CONTENT_SCHEMA_KEY,
        ], true)) {
            $schema
                ->modifyActionsUsing(fn(Action $action): Action => $action
                    ->defaultSize(Size::Small)
                    ->defaultTemplate(Action::LINK_TEMPLATE))
                ->modifyActionGroupsUsing(fn(ActionGroup $group): ActionGroup => $group->defaultSize(Size::Small));
        }

        return $schema;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function getExtraTemplateData(): array
    {
        if ($this->shouldPersistCollapsed() && $this->isCollapsible() && !$this->isAside() && blank($this->getId())) {
            throw new LogicException('A section that persists its collapsed state needs a heading, an id() or a key(), so it stores under a key of its own.');
        }

        $id = $this->getId();
        if ($id === '') {
            $id = null;
        }

        $hasHeading = filled($this->getHeading());
        $hasDescription = filled($this->getDescription());
        $hasLabel = filled($this->getLabel());

        $labelId = $id !== null && $hasLabel && !$hasHeading ? "{$id}-label" : null;
        $headingId = $id !== null && $hasHeading ? "{$id}-heading" : null;
        $descriptionId = $id !== null && $hasDescription ? "{$id}-description" : null;
        $contentId = $id !== null ? "{$id}-content" : null;

        return [
            ...parent::getExtraTemplateData(),
            'id' => $id,
            'collapsible' => $this->isCollapsible() && !$this->isAside(),
            'labelId' => $labelId,
            'labelledById' => $headingId ?? $labelId,
            'headingId' => $headingId,
            'descriptionId' => $descriptionId,
            'contentId' => $contentId,
            'contentSchema' => $this->getChildSchema()?->extraAttributes(['class' => 'sy-section-content']),
            'afterHeaderSchema' => $this->getChildSchema(static::AFTER_HEADER_SCHEMA_KEY),
            'footerSchema' => $this->getChildSchema(static::FOOTER_SCHEMA_KEY),
            'beforeLabelSchema' => $this->getChildSchema(static::BEFORE_LABEL_SCHEMA_KEY),
            'afterLabelSchema' => $this->getChildSchema(static::AFTER_LABEL_SCHEMA_KEY),
            'aboveContentSchema' => $this->getChildSchema(static::ABOVE_CONTENT_SCHEMA_KEY),
            'belowContentSchema' => $this->getChildSchema(static::BELOW_CONTENT_SCHEMA_KEY),
        ];
    }

    public function getHeadingsCount(): int
    {
        if (blank($this->getHeading())) {
            return 0;
        }

        return 1;
    }
}
