<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Schema;
use Sylament\Support\Enums\Size;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

trait HasSlotSchemas
{
    public const string ABOVE_LABEL_SCHEMA_KEY = 'above_label';

    public const string BELOW_LABEL_SCHEMA_KEY = 'below_label';

    public const string BEFORE_LABEL_SCHEMA_KEY = 'before_label';

    public const string AFTER_LABEL_SCHEMA_KEY = 'after_label';

    public const string ABOVE_CONTENT_SCHEMA_KEY = 'above_content';

    public const string BELOW_CONTENT_SCHEMA_KEY = 'below_content';

    public const string BEFORE_CONTENT_SCHEMA_KEY = 'before_content';

    public const string AFTER_CONTENT_SCHEMA_KEY = 'after_content';

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function aboveLabel(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::ABOVE_LABEL_SCHEMA_KEY);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function belowLabel(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::BELOW_LABEL_SCHEMA_KEY);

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

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function beforeContent(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::BEFORE_CONTENT_SCHEMA_KEY);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function afterContent(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components, static::AFTER_CONTENT_SCHEMA_KEY);

        return $this;
    }

    protected function makeChildSchema(string $key): Schema
    {
        $schema = parent::makeChildSchema($key);

        if (in_array($key, [static::AFTER_LABEL_SCHEMA_KEY, static::AFTER_CONTENT_SCHEMA_KEY], true)) {
            $schema->alignEnd();
        }

        return $schema;
    }

    protected function configureChildSchema(Schema $schema, string $key): Schema
    {
        $schema = parent::configureChildSchema($schema, $key);

        if (in_array($key, $this->getSlotSchemaKeys(), true)) {
            $schema
                ->inline()
                ->embeddedInParentComponent()
                ->modifyActionsUsing(fn(Action $action): Action => $action
                    ->defaultSize(Size::Small)
                    ->defaultTemplate(Action::LINK_TEMPLATE))
                ->modifyActionGroupsUsing(fn(ActionGroup $actionGroup): ActionGroup => $actionGroup->defaultSize(Size::Small));
        }

        return $schema;
    }

    /**
     * @return list<string>
     */
    protected function getSlotSchemaKeys(): array
    {
        return [
            static::ABOVE_LABEL_SCHEMA_KEY,
            static::BELOW_LABEL_SCHEMA_KEY,
            static::BEFORE_LABEL_SCHEMA_KEY,
            static::AFTER_LABEL_SCHEMA_KEY,
            static::ABOVE_CONTENT_SCHEMA_KEY,
            static::BELOW_CONTENT_SCHEMA_KEY,
            static::BEFORE_CONTENT_SCHEMA_KEY,
            static::AFTER_CONTENT_SCHEMA_KEY,
        ];
    }
}
