<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tables\Table;

final class ReportsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('reports')
            ->path('reports')
            ->bootUsing(function (): void {
                Table::configureUsing(
                    fn(Table $table): Table => $table
                        ->paginationPageOptions([
                            50,
                            100,
                        ]),
                );
            });
    }
}

return ReportsPanelProvider::class;
