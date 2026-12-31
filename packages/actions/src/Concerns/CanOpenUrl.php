<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use Closure;

use function Sylament\Support\sanitize_url;

trait CanOpenUrl
{
    private const array URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    protected bool|Closure $shouldOpenUrlInNewTab = false;

    protected string|Closure|null $url = null;

    public function openUrlInNewTab(bool|Closure $condition = true): static
    {
        $this->shouldOpenUrlInNewTab = $condition;

        return $this;
    }

    public function url(string|Closure|null $url, bool|Closure|null $shouldOpenInNewTab = null): static
    {
        if ($shouldOpenInNewTab !== null) {
            $this->openUrlInNewTab($shouldOpenInNewTab);
        }

        $this->url = $url;

        return $this;
    }

    public function getUrl(): ?string
    {
        if ($this->hasModal()) {
            return null;
        }

        if (($this->hasAuthorizationNotification() || $this->hasAuthorizationTooltip()) && (! $this->isAuthorized())) {
            return null;
        }

        $url = $this->evaluate($this->url);

        // An empty URL asks for no link, so the host's does not take its place.
        if ($url === '') {
            return null;
        }

        return sanitize_url($url, self::URL_SCHEMES)
            ?? sanitize_url($this->getLiveComponentOrNull()?->getDefaultActionUrl($this), self::URL_SCHEMES);
    }

    public function shouldOpenUrlInNewTab(): bool
    {
        return (bool) $this->evaluate($this->shouldOpenUrlInNewTab);
    }

    public function hasUrl(): bool
    {
        return $this->url !== null;
    }
}
