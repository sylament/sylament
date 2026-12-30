<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use BackedEnum;
use Closure;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use Locale;
use LogicException;
use NumberFormatter;
use Sylament\Support\Contracts\HasDefaultDataFormattingSettings;
use Sylament\Support\Enums\ArgumentValue;
use Sylament\Support\Twig\Template;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;
use function Symfony\Component\String\u;

trait CanFormatValue
{
    use CanConfigureCommonMark;

    protected mixed $formatStateUsing = null;

    protected int|Closure|null $characterLimit = null;

    protected string|Closure|null $characterLimitEnd = null;

    protected string|Markup|Template|TranslatableInterface|Closure|null $prefix = null;

    protected string|Markup|Template|TranslatableInterface|Closure|null $suffix = null;

    protected bool|Closure $isHtml = false;

    protected bool|Closure $isMarkdown = false;

    /**
     * @internal the service `setHtmlSanitizer()` injects
     */
    protected ?HtmlSanitizerInterface $htmlSanitizer = null;

    protected bool $isMoney = false;

    protected bool $isNumeric = false;

    #[Required]
    public function setHtmlSanitizer(HtmlSanitizerInterface $htmlSanitizer): void
    {
        $this->htmlSanitizer = $htmlSanitizer;
    }

    public function formatStateUsing(mixed $callback): static
    {
        $this->formatStateUsing = $callback;

        return $this;
    }

    public function limit(int|Closure|null $length = 100, string|Closure|null $end = '...'): static
    {
        $this->characterLimit = $length;
        $this->characterLimitEnd = $end;

        return $this;
    }

    public function money(string|BackedEnum|Closure|null $currency = null, int|Closure $divideBy = 0, string|BackedEnum|Closure|null $locale = null, int|Closure|null $decimalPlaces = null): static
    {
        $this->isMoney = true;

        $this->formatStateUsing(static function (self $formattable, mixed $state, ?object $relatedRecord) use ($currency, $divideBy, $locale, $decimalPlaces): mixed {
            if (blank($state)) {
                return null;
            }

            if (!is_numeric($state)) {
                return $state;
            }

            $parameters = $formattable->getStateEvaluationParameters($state, $relatedRecord, hasState: true);
            $amount = (float) $state;
            $divisor = $formattable->evaluate($divideBy, $parameters);

            if ($divisor) {
                $amount /= $divisor;
            }

            $formatter = new NumberFormatter($formattable->resolveNumberLocale($locale, $parameters), NumberFormatter::CURRENCY);
            $precision = $formattable->evaluate($decimalPlaces, $parameters);

            if ($precision !== null) {
                $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $precision);
            }

            $code = $formattable->evaluate($currency, $parameters) ?? $formattable->getDataFormattingSettings()->getDefaultCurrency();

            return $formattable->formatterResult($formatter->formatCurrency($amount, $code instanceof BackedEnum ? (string) $code->value : $code));
        });

        return $this;
    }

    public function numeric(int|Closure|null $decimalPlaces = null, string|Closure|ArgumentValue|null $decimalSeparator = ArgumentValue::Default, string|Closure|ArgumentValue|null $thousandsSeparator = ArgumentValue::Default, int|Closure|null $maxDecimalPlaces = null, string|BackedEnum|Closure|null $locale = null): static
    {
        $this->isNumeric = true;

        $this->formatStateUsing(static function (self $formattable, mixed $state, ?object $relatedRecord) use ($decimalPlaces, $decimalSeparator, $locale, $maxDecimalPlaces, $thousandsSeparator): mixed {
            if (blank($state)) {
                return null;
            }

            if (!is_numeric($state)) {
                return $state;
            }

            $parameters = $formattable->getStateEvaluationParameters($state, $relatedRecord, hasState: true);
            $precision = $formattable->evaluate($decimalPlaces, $parameters);
            $decimalSeparator = $formattable->evaluate($decimalSeparator, $parameters);
            $thousandsSeparator = $formattable->evaluate($thousandsSeparator, $parameters);

            if ($decimalSeparator !== ArgumentValue::Default || $thousandsSeparator !== ArgumentValue::Default) {
                $decimalSeparator = $decimalSeparator === ArgumentValue::Default ? '.' : $decimalSeparator;
                $thousandsSeparator = $thousandsSeparator === ArgumentValue::Default ? ',' : $thousandsSeparator;

                if ($precision !== null) {
                    return number_format((float) $state, $precision, $decimalSeparator, $thousandsSeparator);
                }

                $formatter = new NumberFormatter('en', NumberFormatter::DECIMAL);
                $maxPrecision = $formattable->evaluate($maxDecimalPlaces, $parameters);

                if ($maxPrecision !== null) {
                    $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $maxPrecision);
                }

                return strtr($formattable->formatterResult($formatter->format((float) $state)), [',' => $thousandsSeparator ?? ',', '.' => $decimalSeparator ?? '.']);
            }

            $formatter = new NumberFormatter($formattable->resolveNumberLocale($locale, $parameters), NumberFormatter::DECIMAL);
            $maxPrecision = $formattable->evaluate($maxDecimalPlaces, $parameters);

            if ($maxPrecision !== null) {
                $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $maxPrecision);
            } elseif ($precision !== null) {
                $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $precision);
            }

            return $formattable->formatterResult($formatter->format((float) $state));
        });

        return $this;
    }

    public function html(bool|Closure $condition = true): static
    {
        $this->isHtml = $condition;

        return $this;
    }

    public function markdown(bool|Closure $condition = true): static
    {
        $this->isMarkdown = $condition;

        return $this;
    }

    public function prefix(string|Markup|Template|TranslatableInterface|Closure|null $prefix): static
    {
        $this->prefix = $prefix;

        return $this;
    }

    public function suffix(string|Markup|Template|TranslatableInterface|Closure|null $suffix): static
    {
        $this->suffix = $suffix;

        return $this;
    }

    public function getCharacterLimit(mixed $state = null, ?object $relatedRecord = null): ?int
    {
        return $this->evaluate($this->characterLimit, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));
    }

    public function getCharacterLimitEnd(mixed $state = null, ?object $relatedRecord = null): ?string
    {
        return $this->evaluate($this->characterLimitEnd, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));
    }

    public function getPrefix(mixed $state = null, ?object $relatedRecord = null): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->prefix, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0))));
    }

    public function getSuffix(mixed $state = null, ?object $relatedRecord = null): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->suffix, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0))));
    }

    public function isHtml(mixed $state = null, ?object $relatedRecord = null): bool
    {
        return (bool) $this->evaluate($this->isHtml, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0))
            || (func_num_args() > 0 ? $this->isMarkdown($state, $relatedRecord) : $this->isMarkdown());
    }

    public function isMarkdown(mixed $state = null, ?object $relatedRecord = null): bool
    {
        return (bool) $this->evaluate($this->isMarkdown, $this->getStateEvaluationParameters($state, $relatedRecord, hasState: func_num_args() > 0));
    }

    /**
     * The locale the intl formatters run under: the per-call one, else the host's setting,
     * else the process default, which Symfony's `Request::setLocale()` keeps in step
     * with the request locale.
     *
     * @param array<string, mixed> $parameters
     */
    private function resolveNumberLocale(string|BackedEnum|Closure|null $locale, array $parameters): string
    {
        $locale = $this->evaluate($locale, $parameters) ?? $this->getDataFormattingSettings()->getDefaultNumberLocale() ?? Locale::getDefault();

        return $locale instanceof BackedEnum ? (string) $locale->value : $locale;
    }

    private function formatterResult(string|false $formatted): string
    {
        if ($formatted === false) {
            throw new LogicException(sprintf('%s could not format its state as a number.', ucfirst($this->describeForFormatting())));
        }

        return $formatted;
    }

    /**
     * Markdown first, the sanitizer always last: the converter passes raw HTML through
     * by design, so the sanitizer is the only guard in front of the emitted `Markup`.
     */
    private function sanitizeState(string $state, mixed $item, ?object $relatedRecord): string
    {
        if ($this->isMarkdown($item, $relatedRecord)) {
            if (! class_exists(GithubFlavoredMarkdownConverter::class)) {
                throw new LogicException(sprintf('%s sets markdown(), which needs the suggested league/commonmark package: run `composer require league/commonmark`.', ucfirst($this->describeForFormatting())));
            }

            $converter = new GithubFlavoredMarkdownConverter($this->getCommonMarkOptions($item, $relatedRecord));

            foreach ($this->getCommonMarkExtensions($item, $relatedRecord) as $extension) {
                $converter->getEnvironment()->addExtension($extension);
            }

            $state = (string) $converter->convert($state);
        }

        return $this->getHtmlSanitizer()->sanitize($state);
    }

    private function getHtmlSanitizer(): HtmlSanitizerInterface
    {
        return $this->htmlSanitizer ?? throw new LogicException(sprintf('%s has no HTML sanitizer, which html() and markdown() need: build the %s through the container rather than with new.', ucfirst($this->describeForFormatting()), $this->evaluationIdentifier));
    }

    private function truncateCharacters(string $state, mixed $item, ?object $relatedRecord): string
    {
        if ($characterLimit = $this->getCharacterLimit($item, $relatedRecord)) {
            $string = u($state);

            if ($string->length() > $characterLimit) {
                $state = (string) $string->slice(0, $characterLimit)->trimEnd()->append($this->getCharacterLimitEnd($item, $relatedRecord) ?? '');
            }
        }

        return $state;
    }

    private function affixState(string $state, bool $isMarkup, mixed $item, ?object $relatedRecord): string|Markup
    {
        $prefix = $this->getPrefix($item, $relatedRecord);
        $suffix = $this->getSuffix($item, $relatedRecord);

        if (! $isMarkup && (($prefix instanceof Markup) || ($suffix instanceof Markup))) {
            $isMarkup = true;
            $state = $this->escape($state);
        }

        if (filled($prefix)) {
            $state = ($isMarkup && ! $prefix instanceof Markup ? $this->escape((string) $prefix) : (string) $prefix) . $state;
        }

        if (filled($suffix)) {
            $state .= $isMarkup && ! $suffix instanceof Markup ? $this->escape((string) $suffix) : (string) $suffix;
        }

        return $isMarkup ? new Markup($state, 'UTF-8') : $state;
    }

    /**
     * Escapes with Twig's default `html` strategy. `formatState()` has no `Environment`
     * in scope, so it cannot reach Twig's escaper; the value is concatenated into a
     * `Markup` that templates render raw, and this is the only guard in front of it.
     */
    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * The object whose defaults a date, money or number formatter falls back to.
     *
     * @internal
     */
    abstract protected function getDataFormattingSettings(): HasDefaultDataFormattingSettings;

    /**
     * What a failure message calls this component, in lower case, as in `column [price]`.
     *
     * @internal
     */
    abstract protected function describeForFormatting(): string;
}
