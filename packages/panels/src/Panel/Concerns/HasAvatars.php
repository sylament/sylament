<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use Sylament\Panels\AvatarProviders\Contracts\AvatarProvider;
use Sylament\Panels\AvatarProviders\UiAvatarsProvider;

trait HasAvatars
{
    /**
     * @var class-string<AvatarProvider>|Closure
     */
    protected string|Closure $defaultAvatarProvider = UiAvatarsProvider::class;

    /**
     * @param class-string<AvatarProvider>|Closure $provider
     */
    public function defaultAvatarProvider(string|Closure $provider): static
    {
        $this->defaultAvatarProvider = $provider;

        return $this;
    }

    /**
     * @return class-string<AvatarProvider>
     */
    public function getDefaultAvatarProvider(): string
    {
        return $this->evaluate($this->defaultAvatarProvider);
    }
}
