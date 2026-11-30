<?php

declare(strict_types=1);

namespace Sylament\Panels\Navigation\Concerns;

use Closure;
use Sylament\Support\Twig\ComponentAttributeBag;

trait HasExtraSidebarAttributes
{
    /**
     * @var array<array<mixed>|Closure>
     */
    protected array $extraSidebarAttributes = [];

    /**
     * @param array<mixed>|Closure $attributes
     */
    public function extraSidebarAttributes(array|Closure $attributes, bool $merge = false): static
    {
        if ($merge) {
            if (is_array($attributes) && in_array($attributes, $this->extraSidebarAttributes, strict: true)) {
                return $this;
            }

            $this->extraSidebarAttributes[] = $attributes;
        } else {
            $this->extraSidebarAttributes = [$attributes];
        }

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtraSidebarAttributes(): array
    {
        $attributeBag = new ComponentAttributeBag();

        foreach ($this->extraSidebarAttributes as $extraSidebarAttributes) {
            $attributeBag = $attributeBag->merge($this->evaluate($extraSidebarAttributes) ?: []);
        }

        return $attributeBag->getAttributes();
    }

    public function getExtraSidebarAttributeBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->getExtraSidebarAttributes());
    }
}
