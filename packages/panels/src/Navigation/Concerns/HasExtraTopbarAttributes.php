<?php

declare(strict_types=1);

namespace Sylament\Panels\Navigation\Concerns;

use Closure;
use Sylament\Support\Twig\ComponentAttributeBag;

trait HasExtraTopbarAttributes
{
    /**
     * @var array<array<mixed>|Closure>
     */
    protected array $extraTopbarAttributes = [];

    /**
     * @param array<mixed>|Closure $attributes
     */
    public function extraTopbarAttributes(array|Closure $attributes, bool $merge = false): static
    {
        if ($merge) {
            if (is_array($attributes) && in_array($attributes, $this->extraTopbarAttributes, strict: true)) {
                return $this;
            }

            $this->extraTopbarAttributes[] = $attributes;
        } else {
            $this->extraTopbarAttributes = [$attributes];
        }

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtraTopbarAttributes(): array
    {
        $attributeBag = new ComponentAttributeBag();

        foreach ($this->extraTopbarAttributes as $extraTopbarAttributes) {
            $attributeBag = $attributeBag->merge($this->evaluate($extraTopbarAttributes) ?: []);
        }

        return $attributeBag->getAttributes();
    }

    public function getExtraTopbarAttributeBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->getExtraTopbarAttributes());
    }
}
