<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use LogicException;
use Sylament\Panels\FontProviders\BunnyFontProvider;
use Sylament\Panels\FontProviders\Contracts\FontProvider;
use Sylament\Panels\FontProviders\LocalFontProvider;
use Twig\Markup;

use function Sylament\Support\filled;

trait HasFont
{
    protected string|Closure|null $fontFamily = null;

    protected string|Closure|null $fontProvider = null;

    protected string|Closure|null $fontUrl = null;

    /**
     * @var array<string>|Closure|null
     */
    protected array|Closure|null $fontPreload = null;

    protected string|Closure|null $monoFontFamily = null;

    protected string|Closure|null $monoFontProvider = null;

    protected string|Closure|null $monoFontUrl = null;

    /**
     * @var array<string>|Closure|null
     */
    protected array|Closure|null $monoFontPreload = null;

    protected string|Closure|null $serifFontFamily = null;

    protected string|Closure|null $serifFontProvider = null;

    protected string|Closure|null $serifFontUrl = null;

    /**
     * @var array<string>|Closure|null
     */
    protected array|Closure|null $serifFontPreload = null;

    /**
     * @param array<string>|Closure|null $preload
     */
    public function font(string|Closure|null $family, string|Closure|null $url = null, string|Closure|null $provider = null, array|Closure|null $preload = null): static
    {
        $this->fontFamily = $family;
        $this->fontUrl = $url;
        $this->fontPreload = $preload;

        if (filled($provider)) {
            $this->fontProvider = $provider;
        }

        return $this;
    }

    public function getFontFamily(): string
    {
        return $this->evaluate($this->fontFamily) ?? 'Inter Variable';
    }

    public function hasCustomFontFamily(): bool
    {
        return $this->fontFamily !== null;
    }

    /**
     * @internal
     */
    public function getFontHtml(): Markup
    {
        return $this->makeFontProvider($this->getFontProvider())->getHtml(
            $this->getFontFamily(),
            $this->getFontUrl(),
        );
    }

    public function getFontProvider(): string
    {
        return $this->evaluate($this->fontProvider) ?? (($this->hasCustomFontFamily()) ? BunnyFontProvider::class : LocalFontProvider::class);
    }

    public function getFontUrl(): ?string
    {
        return $this->evaluate($this->fontUrl);
    }

    /**
     * @return array<string>
     */
    public function getFontPreload(): array
    {
        $preload = $this->evaluate($this->fontPreload);

        if ($preload !== null) {
            return $preload;
        }

        if (! $this->hasCustomFontFamily()) {
            return $this->getDefaultFontPreload('inter');
        }

        return [];
    }

    /**
     * @param array<string>|Closure|null $preload
     */
    public function monoFont(string|Closure|null $family, string|Closure|null $url = null, string|Closure|null $provider = null, array|Closure|null $preload = null): static
    {
        $this->monoFontFamily = $family;
        $this->monoFontUrl = $url;
        $this->monoFontPreload = $preload;

        if (filled($provider)) {
            $this->monoFontProvider = $provider;
        }

        return $this;
    }

    public function getMonoFontFamily(): string
    {
        return $this->evaluate($this->monoFontFamily) ?? 'ui-monospace';
    }

    public function hasCustomMonoFontFamily(): bool
    {
        return $this->monoFontFamily !== null;
    }

    /**
     * @internal
     */
    public function getMonoFontHtml(): Markup
    {
        return $this->makeFontProvider($this->getMonoFontProvider())->getHtml(
            $this->getMonoFontFamily(),
            $this->getMonoFontUrl(),
        );
    }

    public function getMonoFontProvider(): string
    {
        return $this->evaluate($this->monoFontProvider) ?? (($this->hasCustomMonoFontFamily()) ? BunnyFontProvider::class : LocalFontProvider::class);
    }

    public function getMonoFontUrl(): ?string
    {
        return $this->evaluate($this->monoFontUrl);
    }

    /**
     * @return array<string>
     */
    public function getMonoFontPreload(): array
    {
        return $this->evaluate($this->monoFontPreload) ?? [];
    }

    /**
     * @param array<string>|Closure|null $preload
     */
    public function serifFont(string|Closure|null $family, string|Closure|null $url = null, string|Closure|null $provider = null, array|Closure|null $preload = null): static
    {
        $this->serifFontFamily = $family;
        $this->serifFontUrl = $url;
        $this->serifFontPreload = $preload;

        if (filled($provider)) {
            $this->serifFontProvider = $provider;
        }

        return $this;
    }

    public function getSerifFontFamily(): string
    {
        return $this->evaluate($this->serifFontFamily) ?? 'ui-serif';
    }

    public function hasCustomSerifFontFamily(): bool
    {
        return $this->serifFontFamily !== null;
    }

    /**
     * @internal
     */
    public function getSerifFontHtml(): Markup
    {
        return $this->makeFontProvider($this->getSerifFontProvider())->getHtml(
            $this->getSerifFontFamily(),
            $this->getSerifFontUrl(),
        );
    }

    public function getSerifFontProvider(): string
    {
        return $this->evaluate($this->serifFontProvider) ?? (($this->hasCustomSerifFontFamily()) ? BunnyFontProvider::class : LocalFontProvider::class);
    }

    public function getSerifFontUrl(): ?string
    {
        return $this->evaluate($this->serifFontUrl);
    }

    /**
     * @return array<string>
     */
    public function getSerifFontPreload(): array
    {
        return $this->evaluate($this->serifFontPreload) ?? [];
    }

    /**
     * @return array<string>
     */
    protected function getDefaultFontPreload(string $fontId): array
    {
        return match ($fontId) {
            'inter' => ['@sylament/support/styles/fonts/inter-latin-wght-normal.woff2'],
            default => [],
        };
    }

    /**
     * @internal
     */
    protected function makeFontProvider(string $provider): FontProvider
    {
        if (! is_a($provider, FontProvider::class, true)) {
            throw new LogicException(sprintf('The font provider "%s" is no class implementing %s.', $provider, FontProvider::class));
        }

        return new $provider();
    }
}
