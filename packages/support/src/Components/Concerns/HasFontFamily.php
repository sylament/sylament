<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use Closure;
use Sylament\Support\Enums\FontFamily;

trait HasFontFamily
{
    use EvaluatesItemState;

    protected FontFamily|string|Closure|null $fontFamily = null;

    public function fontFamily(FontFamily|string|Closure|null $family): static
    {
        $this->fontFamily = $family;

        return $this;
    }

    public function getFontFamily(mixed $state = null, ?object $relatedRecord = null): FontFamily|string|null
    {
        $family = $this->evaluate($this->fontFamily, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));

        if (is_string($family)) {
            return FontFamily::tryFrom($family) ?? $family;
        }

        return $family;
    }

    public function getFontFamilyClass(mixed $state = null, ?object $relatedRecord = null): ?string
    {
        $fontFamily = func_num_args() > 0 ? $this->getFontFamily($state, $relatedRecord) : $this->getFontFamily();

        if ($fontFamily instanceof FontFamily) {
            return 'sy-font-' . $fontFamily->value;
        }

        return $fontFamily;
    }

    public function hasFontFamily(): bool
    {
        return $this->fontFamily !== null;
    }
}
