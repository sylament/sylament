<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;

trait HasFieldWrapper
{
    protected string|Closure|null $fieldWrapperView = null;

    public function fieldWrapperView(string|Closure|null $view): static
    {
        $this->fieldWrapperView = $view;

        return $this;
    }

    public function getFieldWrapperView(): string
    {
        return $this->getCustomFieldWrapperView()
            ?? $this->getContainer()->getCustomFieldWrapperView()
            ?? 'SylamentForms:FieldWrapper';
    }

    public function getCustomFieldWrapperView(): ?string
    {
        return $this->evaluate($this->fieldWrapperView);
    }
}
