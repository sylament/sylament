<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;

/**
 * A plugin whose `boot()` swaps every text input's template for one reading `Swapped input <name>`.
 */
final class TemplateSwapPlugin extends Plugin
{
    public function getId(): string
    {
        return 'template-swap';
    }

    public function register(Panel $panel): void
    {
    }

    public function boot(Panel $panel): void
    {
        TextInput::configureUsing(static fn (TextInput $input): TextInput => $input->template('@Fixtures/panels/swapped-text-input.html.twig'));
    }
}
