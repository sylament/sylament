<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use BackedEnum;
use Closure;
use Sylament\Actions\Action;
use Sylament\Schemas\Components\Icon;
use Sylament\Schemas\Components\Text;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\filled;

trait HasHint
{
    protected string|Markup|Template|TranslatableInterface|Closure|null $hint = null;

    /**
     * @var array<Action|Closure>
     */
    protected array $hintActions = [];

    /**
     * @var string|array<string>|Closure|null
     */
    protected string|array|Closure|null $hintColor = null;

    protected string|BackedEnum|Markup|Template|Closure|null $hintIcon = null;

    protected string|TranslatableInterface|Closure|null $hintIconTooltip = null;

    protected function setUpHint(): void
    {
        $this->fixedChildComponents(static function (self $component): array {
            $components = [];

            if ($component->hasHint()) {
                $components[] = Text::make(static function (Text $component): string|Markup|null {
                    /** @var self $field */
                    $field = $component->getContainer()->getParentComponent();

                    return $field->getHint();
                })
                    ->color(static function (Text $component): string|array|null {
                        /** @var self $field */
                        $field = $component->getContainer()->getParentComponent();

                        return $field->getHintColor();
                    })
                    ->visible(static function (Text $component): bool {
                        /** @var self $field */
                        $field = $component->getContainer()->getParentComponent();

                        return filled($field->getHint());
                    });
            }

            if ($component->hasHintIcon()) {
                $components[] = Icon::make(static function (Icon $component): string|BackedEnum|Markup|null {
                    /** @var self $field */
                    $field = $component->getContainer()->getParentComponent();

                    return $field->getHintIcon();
                })
                    ->tooltip(static function (Icon $component): ?string {
                        /** @var self $field */
                        $field = $component->getContainer()->getParentComponent();

                        return $field->getHintIconTooltip();
                    })
                    ->visible(static function (Icon $component): bool {
                        /** @var self $field */
                        $field = $component->getContainer()->getParentComponent();

                        return filled($field->getHintIcon());
                    })
                    ->color(static function (Icon $component): string|array|null {
                        /** @var self $field */
                        $field = $component->getContainer()->getParentComponent();

                        return $field->getHintColor();
                    });
            }

            return [
                ...$components,
                ...$component->getHintActions(),
            ];
        }, static::AFTER_LABEL_SCHEMA_KEY);
    }

    public function hint(string|Markup|Template|TranslatableInterface|Closure|null $hint): static
    {
        $this->hint = $hint;

        return $this;
    }

    /**
     * @param string|array<string>|Closure|null $color
     */
    public function hintColor(string|array|Closure|null $color): static
    {
        $this->hintColor = $color;

        return $this;
    }

    public function hintIcon(string|BackedEnum|Markup|Template|Closure|null $icon, string|TranslatableInterface|Closure|null $tooltip = null): static
    {
        $this->hintIcon = $icon;

        if (func_num_args() >= 2) {
            $this->hintIconTooltip($tooltip);
        }

        return $this;
    }

    public function hintIconTooltip(string|TranslatableInterface|Closure|null $tooltip): static
    {
        $this->hintIconTooltip = $tooltip;

        return $this;
    }

    public function hintAction(Action|Closure $action): static
    {
        $this->hintActions([$action]);

        return $this;
    }

    /**
     * @param array<Action|Closure> $actions
     */
    public function hintActions(array $actions): static
    {
        $this->hintActions = [
            ...$this->hintActions,
            ...$actions,
        ];

        return $this;
    }

    public function hasHint(): bool
    {
        return filled($this->getHint());
    }

    public function getHint(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->hint)));
    }

    /**
     * @return string|array<string>|null
     */
    public function getHintColor(): string|array|null
    {
        return $this->evaluate($this->hintColor);
    }

    public function hasHintIcon(): bool
    {
        return filled($this->hintIcon);
    }

    public function getHintIcon(): string|BackedEnum|Markup|null
    {
        return $this->renderTemplate($this->evaluate($this->hintIcon));
    }

    public function getHintIconTooltip(): ?string
    {
        $tooltip = $this->translateText($this->evaluate($this->hintIconTooltip));

        return $tooltip === null ? null : (string) $tooltip;
    }

    /**
     * @return list<Action>
     */
    public function getHintActions(): array
    {
        return array_values(array_filter(array_map(
            fn(Action|Closure|null $hintAction): ?Action => $this->evaluate($hintAction),
            $this->hintActions,
        )));
    }
}
