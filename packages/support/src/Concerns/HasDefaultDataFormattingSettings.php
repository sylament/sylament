<?php

declare(strict_types=1);

namespace Sylament\Support\Concerns;

use Closure;
use Sylament\Support\Contracts\HasDefaultDataFormattingSettings as HasDefaultDataFormattingSettingsContract;

trait HasDefaultDataFormattingSettings
{
    protected string|Closure|null $defaultCurrency = null;

    protected string|Closure|null $defaultDateDisplayFormat = null;

    protected string|Closure $defaultIsoDateDisplayFormat = 'L';

    protected string|Closure|null $defaultDateTimeDisplayFormat = null;

    protected string|Closure $defaultIsoDateTimeDisplayFormat = 'LLL';

    protected string|Closure|null $defaultNumberLocale = null;

    protected string|Closure|null $defaultTimeDisplayFormat = null;

    protected string|Closure $defaultIsoTimeDisplayFormat = 'LT';

    public function defaultDateDisplayFormat(string|Closure $format): static
    {
        $this->defaultDateDisplayFormat = $format;

        return $this;
    }

    public function defaultDateTimeDisplayFormat(string|Closure $format): static
    {
        $this->defaultDateTimeDisplayFormat = $format;

        return $this;
    }

    public function defaultTimeDisplayFormat(string|Closure $format): static
    {
        $this->defaultTimeDisplayFormat = $format;

        return $this;
    }

    public function defaultIsoDateDisplayFormat(string|Closure $format): static
    {
        $this->defaultIsoDateDisplayFormat = $format;

        return $this;
    }

    public function defaultIsoDateTimeDisplayFormat(string|Closure $format): static
    {
        $this->defaultIsoDateTimeDisplayFormat = $format;

        return $this;
    }

    public function defaultIsoTimeDisplayFormat(string|Closure $format): static
    {
        $this->defaultIsoTimeDisplayFormat = $format;

        return $this;
    }

    public function defaultNumberLocale(string|Closure|null $locale): static
    {
        $this->defaultNumberLocale = $locale;

        return $this;
    }

    public function defaultCurrency(string|Closure $currency): static
    {
        $this->defaultCurrency = $currency;

        return $this;
    }

    public function getDefaultDateDisplayFormat(): string
    {
        return $this->evaluate($this->defaultDateDisplayFormat) ?? $this->getParentDataFormattingSettings()?->getDefaultDateDisplayFormat() ?? 'M j, Y';
    }

    public function getDefaultDateTimeDisplayFormat(): string
    {
        return $this->evaluate($this->defaultDateTimeDisplayFormat) ?? $this->getParentDataFormattingSettings()?->getDefaultDateTimeDisplayFormat() ?? 'M j, Y H:i:s';
    }

    public function getDefaultTimeDisplayFormat(): string
    {
        return $this->evaluate($this->defaultTimeDisplayFormat) ?? $this->getParentDataFormattingSettings()?->getDefaultTimeDisplayFormat() ?? 'H:i:s';
    }

    public function getDefaultIsoDateDisplayFormat(): string
    {
        return $this->evaluate($this->defaultIsoDateDisplayFormat);
    }

    public function getDefaultIsoDateTimeDisplayFormat(): string
    {
        return $this->evaluate($this->defaultIsoDateTimeDisplayFormat);
    }

    public function getDefaultIsoTimeDisplayFormat(): string
    {
        return $this->evaluate($this->defaultIsoTimeDisplayFormat);
    }

    public function getDefaultNumberLocale(): ?string
    {
        return $this->evaluate($this->defaultNumberLocale) ?? $this->getParentDataFormattingSettings()?->getDefaultNumberLocale();
    }

    public function getDefaultCurrency(): string
    {
        return $this->evaluate($this->defaultCurrency) ?? $this->getParentDataFormattingSettings()?->getDefaultCurrency() ?? 'usd';
    }

    /**
     * Unsets what a formatter reads, so each is asked of the settings around this object until it is set again.
     *
     * @internal
     */
    public function forgetDataFormattingSettings(): static
    {
        $this->defaultCurrency = null;
        $this->defaultDateDisplayFormat = null;
        $this->defaultDateTimeDisplayFormat = null;
        $this->defaultTimeDisplayFormat = null;
        $this->defaultNumberLocale = null;

        return $this;
    }

    /**
     * What answers for a setting this object was not told.
     */
    protected function getParentDataFormattingSettings(): ?HasDefaultDataFormattingSettingsContract
    {
        return null;
    }
}
