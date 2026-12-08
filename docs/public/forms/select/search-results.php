<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

final class Staff
{
    public const array NAMES = [
        'ada-lovelace' => 'Ada Lovelace',
        'alan-turing' => 'Alan Turing',
        'grace-hopper' => 'Grace Hopper',
        'katherine-johnson' => 'Katherine Johnson',
    ];
}

return Select::make('assignee')
    ->searchable()
    ->getSearchResultsUsing(static fn(string $search): array => array_filter(
        Staff::NAMES,
        static fn(string $name): bool => str_contains(mb_strtolower($name), mb_strtolower($search)),
    ))
    ->getOptionLabelUsing(static fn(?string $value): ?string => Staff::NAMES[(string) $value] ?? null);
