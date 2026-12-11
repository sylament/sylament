<?php

declare(strict_types=1);

namespace App\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;
use Sylament\Tables\Table;

final class StripedTablesPlugin extends Plugin
{
    public function getId(): string
    {
        return 'striped-tables';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void
    {
        Table::configureUsing(
            fn(Table $table): Table => $table
                ->striped(),
        );
    }
}

return StripedTablesPlugin::class;
