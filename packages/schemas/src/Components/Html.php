<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components;

use Closure;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

class Html extends Component
{
    protected string $template = '@SylamentSchemas/partials/Html/index.html.twig';

    protected string|Markup|Template|TranslatableInterface|Closure|null $content = null;

    public static function make(string|Markup|Template|TranslatableInterface|Closure|null $content): static
    {
        $html = static::newInstance();

        $html->content($content);

        $html->configure();

        return $html;
    }

    public function content(string|Markup|Template|TranslatableInterface|Closure|null $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getContent(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->content)));
    }
}
