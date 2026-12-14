<?php

declare(strict_types=1);

namespace App\Panels;

use App\Plugins\CommentsPlugin;
use App\Sylament\Pages\CommentRules;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class PluginCommentsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('community')
            ->path('community')
            ->pages([
                CommentRules::class,
            ])
            ->plugin(
                CommentsPlugin::make()
                    ->moderated(),
            );
    }
}

return PluginCommentsPanelProvider::class;
