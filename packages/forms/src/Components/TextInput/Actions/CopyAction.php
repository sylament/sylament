<?php

declare(strict_types=1);

namespace Sylament\Forms\Components\TextInput\Actions;

use Closure;
use Sylament\Actions\Action;
use Sylament\Forms\Twig\FormsIconAlias;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;

class CopyAction extends Action
{
    protected string|TranslatableInterface|Closure|null $copyMessage = null;

    protected int|Closure|null $copyMessageDuration = null;

    public static function getDefaultName(): ?string
    {
        return 'copy';
    }

    public function copyMessage(string|TranslatableInterface|Closure|null $message): static
    {
        $this->copyMessage = $message;

        return $this;
    }

    public function copyMessageDuration(int|Closure|null $duration): static
    {
        $this->copyMessageDuration = $duration;

        return $this;
    }

    public function getCopyMessage(mixed $state): string
    {
        return (string) $this->translateText($this->evaluate($this->copyMessage, ['state' => $state]) ?? new TranslatableMessage('components.text_input.actions.copy.message', domain: 'sylament-forms'));
    }

    public function getCopyMessageDuration(mixed $state): int
    {
        return $this->evaluate($this->copyMessageDuration, ['state' => $state]) ?? 2000;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(new TranslatableMessage('components.text_input.actions.copy.label', domain: 'sylament-forms'))
            ->icon($this->resolveIcon(FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_COPY, 'heroicons:clipboard-document-list-20-solid'))
            ->defaultColor('gray')
            ->liveComponentClickHandlerEnabled(false)
            ->extraAttributes(static fn (CopyAction $action, mixed $state): array => [
                'data-action' => 'sylament--forms--text-input#copy',
                'class' => 'sy-fo-text-input-copy',
                'data-sylament--forms--text-input-message-param' => $action->getCopyMessage($state),
                'data-sylament--forms--text-input-duration-param' => $action->getCopyMessageDuration($state),
            ], merge: true);
    }
}
