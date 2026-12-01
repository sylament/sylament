<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;
use LogicException;
use Symfony\UX\Turbo\TurboBundle;

trait HasSpaMode
{
    protected bool|Closure $hasSpaMode = false;

    protected bool|Closure $hasSpaPrefetching = false;

    /**
     * @var array<string>|Closure
     */
    protected array|Closure $spaModeUrlExceptions = [];

    public function spa(bool|Closure $condition = true, bool|Closure $hasPrefetching = false): static
    {
        $this->hasSpaMode = $condition;
        $this->hasSpaPrefetching = $hasPrefetching;

        return $this;
    }

    /**
     * @param array<string>|Closure $exceptions
     */
    public function spaUrlExceptions(array|Closure $exceptions): static
    {
        $this->spaModeUrlExceptions = $exceptions;

        return $this;
    }

    public function hasSpaMode(): bool
    {
        $hasSpaMode = (bool) $this->evaluate($this->hasSpaMode);

        if ($hasSpaMode && ! class_exists($this->getTurboBundleClass())) {
            throw new LogicException(sprintf('Panel [%s] calls spa(), which needs the suggested symfony/ux-turbo package: run `composer require symfony/ux-turbo`.', $this->getId()));
        }

        return $hasSpaMode;
    }

    public function hasSpaPrefetching(): bool
    {
        return (bool) $this->evaluate($this->hasSpaPrefetching);
    }

    /**
     * @return array<string>
     */
    public function getSpaUrlExceptions(): array
    {
        return $this->evaluate($this->spaModeUrlExceptions);
    }

    /**
     * @internal the class whose presence proves symfony/ux-turbo is installed
     */
    protected function getTurboBundleClass(): string
    {
        return TurboBundle::class;
    }
}
