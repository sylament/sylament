<?php

declare(strict_types=1);

namespace Sylament\Support\Contracts;

/**
 * The settings a date, money or number formatter reads from whatever holds the
 * component it formats for.
 *
 * @internal
 */
interface HasDefaultDataFormattingSettings
{
    public function getDefaultCurrency(): string;

    public function getDefaultDateDisplayFormat(): string;

    public function getDefaultDateTimeDisplayFormat(): string;

    public function getDefaultTimeDisplayFormat(): string;

    public function getDefaultNumberLocale(): ?string;
}
