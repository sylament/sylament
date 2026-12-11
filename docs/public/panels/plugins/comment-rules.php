<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use App\Plugins\CommentsPlugin;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class CommentRules extends Page
{
    public function content(Schema $schema): Schema
    {
        $text = CommentsPlugin::get()->isModerated()
            ? 'A moderator approves each comment before it shows.'
            : 'A comment shows as soon as it is posted.';

        return $schema
            ->components([
                Text::make($text),
            ]);
    }
}

return CommentRules::class;
