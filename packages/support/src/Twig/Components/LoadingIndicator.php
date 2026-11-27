<?php

declare(strict_types=1);

namespace Sylament\Support\Twig\Components;

use Sylament\Support\Contracts\LoadingIndicator as LoadingIndicatorContract;
use Sylament\Support\Enums\IconSize;
use Sylament\Support\Twig\ComponentAttributeBag;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Twig\Markup;

/**
 * @internal the tag and its `size` prop are the promise; an application replaces the spinner through the `LoadingIndicator` contract
 */
#[AsTwigComponent(
    name: 'SylamentSupport:LoadingIndicator',
    template: '@SylamentSupport/components/LoadingIndicator/index.html.twig',
)]
class LoadingIndicator
{
    private const array KNOWN_SIZES = ['xs', 'sm', 'md', 'lg', 'xl', '2xl'];

    public IconSize|string|null $size = 'md';

    public function __construct(
        private readonly LoadingIndicatorContract $loadingIndicator,
    ) {
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function toHtml(array $attributes): Markup
    {
        $size = $this->size instanceof IconSize ? $this->size->value : $this->size;

        $attributes = new ComponentAttributeBag($attributes)->merge([
            'class' => [
                'sy',
                'sy-loading-indicator',
                in_array($size, self::KNOWN_SIZES, true) ? "sy-size-{$size}" : null,
            ],
        ]);

        return new Markup($this->loadingIndicator->toHtml($attributes), 'UTF-8');
    }
}
