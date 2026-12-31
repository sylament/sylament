<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components\Concerns;

use Closure;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Text;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;

trait HasHelperText
{
    public function helperText(string|Markup|Template|TranslatableInterface|Closure|null $text): static
    {
        return $this->fixedChildComponents(static function (Component $component) use ($text): ?Text {
            $content = $component->translateText($component->renderTemplate($component->evaluate($text)));

            return blank($content) ? null : Text::make($content);
        }, static::BELOW_CONTENT_SCHEMA_KEY);
    }
}
