<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components\RepeatableEntry;

use Closure;
use Sylament\Support\Components\Component;
use Sylament\Support\Components\Concerns\CanWrapHeader;
use Sylament\Support\Components\Concerns\HasAlignment;
use Sylament\Support\Components\Concerns\HasWidth;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

class TableColumn extends Component
{
    use CanWrapHeader;
    use HasAlignment;
    use HasWidth;

    protected string $evaluationIdentifier = 'column';

    protected string|Markup|Template|TranslatableInterface|Closure $label = '';

    protected bool|Closure $isHeaderLabelHidden = false;

    public static function make(string|Markup|Template|TranslatableInterface|Closure $label): static
    {
        $static = static::newInstance();
        $static->label($label);
        $static->configure();

        return $static;
    }

    public function label(string|Markup|Template|TranslatableInterface|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getLabel(): string|Markup
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->label)));
    }

    public function hiddenHeaderLabel(bool|Closure $condition = true): static
    {
        $this->isHeaderLabelHidden = $condition;

        return $this;
    }

    public function isHeaderLabelHidden(): bool
    {
        return (bool) $this->evaluate($this->isHeaderLabelHidden);
    }
}
