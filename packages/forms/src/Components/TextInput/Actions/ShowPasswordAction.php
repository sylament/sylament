<?php

declare(strict_types=1);

namespace Sylament\Forms\Components\TextInput\Actions;

use Sylament\Actions\Action;
use Sylament\Forms\Twig\FormsIconAlias;
use Symfony\Component\Translation\TranslatableMessage;

class ShowPasswordAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'showPassword';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(new TranslatableMessage('components.text_input.actions.show_password.label', domain: 'sylament-forms'))
            ->icon($this->resolveIcon(FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_SHOW_PASSWORD, 'heroicons:eye-20-solid'))
            ->defaultColor('gray')
            ->liveComponentClickHandlerEnabled(false)
            ->extraAttributes([
                'data-action' => 'sylament--forms--text-input#reveal',
                'class' => 'sy-fo-text-input-show-password',
            ], merge: true);
    }
}
