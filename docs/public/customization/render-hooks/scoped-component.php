<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\RenderHook;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\HasRenderHookScopes;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class ScopedPostEditor implements HasRenderHookScopes, InteractsWithSchemas
{
    use DefaultActionTrait;
    use HasSchemas;

    /**
     * @var array<string, mixed>
     */
    #[LiveProp(writable: true)]
    public array $data = [];

    public function mount(): void
    {
        $this->getSchema('form')->fill();
    }

    public function schemas(): array
    {
        return ['form'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('title'),
                RenderHook::make('app::post-editor.after-title'),
            ]);
    }

    public function getRenderHookScopes(): array
    {
        return [self::class];
    }
}

return ScopedPostEditor::class;
