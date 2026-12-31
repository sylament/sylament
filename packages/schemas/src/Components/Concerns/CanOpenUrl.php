<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;
use Sylament\Support\Components\Concerns\EvaluatesItemState;

use function Sylament\Support\sanitize_url;

trait CanOpenUrl
{
    use EvaluatesItemState;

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

    /**
     * Arity-switched: called with no argument it answers only a URL that reads
     * neither the state nor its related record, and called with one only a URL
     * that does — so a cell whose links are per state item renders none on its
     * wrapper.
     */
    public function getUrl(mixed $state = null, ?object $relatedRecord = null): ?string
    {
        if (func_num_args() > 0) {
            return $this->hasStateBasedUrls()
                ? sanitize_url($this->evaluate($this->url, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: true)), self::URL_SCHEMES)
                : null;
        }

        if ($this->hasStateBasedUrls()) {
            return null;
        }

        return sanitize_url($this->evaluate($this->url), self::URL_SCHEMES);
    }

    public function hasStateBasedUrls(): bool
    {
        return $this->evaluationValueIsFunctionAndHasParameter($this->url, parameterName: 'state')
            || $this->evaluationValueIsFunctionAndHasParameter($this->url, parameterName: 'relatedRecord');
    }

    public function shouldOpenUrlInNewTab(): bool
    {
        return (bool) $this->evaluate($this->shouldOpenUrlInNewTab);
    }
}
