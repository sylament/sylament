<?php

declare(strict_types=1);

namespace Sylament\Support\Twig;

use Symfony\Contracts\Service\ResetInterface;
use Twig\Environment;
use Twig\Markup;
use WeakMap;

/**
 * @internal
 */
class TemplateRenderer implements ResetInterface
{
    /**
     * @var WeakMap<Template, Markup>
     */
    private WeakMap $rendered;

    public function __construct(
        private readonly Environment $twig,
    ) {
        $this->rendered = new WeakMap();
    }

    /**
     * A render without extra context is remembered for the instance until the next reset, so a getter read several times renders once per request; extra context is merged over the template's own and never remembered.
     *
     * @param array<string, mixed> $context
     */
    public function render(Template $template, array $context = []): Markup
    {
        if ($context !== []) {
            return $this->renderMarkup($template->name, [...$template->context, ...$context]);
        }

        return $this->rendered[$template] ??= $this->renderMarkup($template->name, $template->context);
    }

    /**
     * The charset every `Markup` this renderer and the render hooks build carries, Twig's own.
     */
    public function getCharset(): string
    {
        return $this->twig->getCharset();
    }

    public function reset(): void
    {
        $this->rendered = new WeakMap();
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderMarkup(string $name, array $context): Markup
    {
        return new Markup($this->twig->render($name, $context), $this->getCharset());
    }
}
