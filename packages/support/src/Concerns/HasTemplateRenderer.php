<?php

declare(strict_types=1);

namespace Sylament\Support\Concerns;

use LogicException;
use Sylament\Support\Twig\Template;
use Sylament\Support\Twig\TemplateRenderer;
use Symfony\Contracts\Service\Attribute\Required;
use Twig\Markup;

trait HasTemplateRenderer
{
    private TemplateRenderer $templateRenderer;

    #[Required]
    public function setTemplateRenderer(TemplateRenderer $templateRenderer): void
    {
        $this->templateRenderer = $templateRenderer;
    }

    /**
     * Any value but a `Template` returns unchanged without asking for the renderer, so a new-built object still renders plain text.
     *
     * @internal
     *
     * @template TValue
     *
     * @param TValue $value
     * @param array<string, mixed> $context
     *
     * @return (TValue is Template ? Markup : TValue)
     *
     * @throws LogicException when the value is a `Template` and the object was built with new, so the container never set a renderer
     */
    protected function renderTemplate(mixed $value, array $context = []): mixed
    {
        if (!$value instanceof Template) {
            return $value;
        }

        if (!isset($this->templateRenderer)) {
            throw new LogicException(sprintf('The [%s] was built without the container, so it cannot render the template "%s": build it through make() after the kernel has booted, or register the class as a service.', static::class, $value->name));
        }

        return $this->templateRenderer->render($value, $context);
    }
}
