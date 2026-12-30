<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components\Concerns;

use Closure;
use Sylament\Support\Twig\ComponentAttributeBag;

trait HasExtraEntryWrapperAttributes
{
    /**
     * @var array<array<mixed>|Closure>
     */
    protected array $extraEntryWrapperAttributes = [];

    /**
     * @param array<mixed>|Closure $attributes
     */
    public function extraEntryWrapperAttributes(array|Closure $attributes, bool $merge = false): static
    {
        if (! $merge) {
            $this->extraEntryWrapperAttributes = [$attributes];
        } elseif (! is_array($attributes) || ! in_array($attributes, $this->extraEntryWrapperAttributes, true)) {
            $this->extraEntryWrapperAttributes[] = $attributes;
        }

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getExtraEntryWrapperAttributes(): array
    {
        $attributeBag = new ComponentAttributeBag();

        foreach ($this->extraEntryWrapperAttributes as $extraEntryWrapperAttributes) {
            $attributeBag = $attributeBag->merge($this->evaluate($extraEntryWrapperAttributes) ?: []);
        }

        return $attributeBag->getAttributes();
    }

    public function getExtraEntryWrapperAttributeBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->getExtraEntryWrapperAttributes());
    }
}
