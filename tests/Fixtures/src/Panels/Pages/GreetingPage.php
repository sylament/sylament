<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Panels\Plugins\GreetingPlugin;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * The {@see GreetingPlugin}'s page: a text reading the greeting its panel's plugin is configured with, and a `title`
 * text input.
 */
#[AsLiveComponent]
final class GreetingPage extends Page
{
    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = ['title' => null];

    public function content(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Text::make(GreetingPlugin::get()->getGreeting()),
            TextInput::make('title'),
        ]);
    }
}
