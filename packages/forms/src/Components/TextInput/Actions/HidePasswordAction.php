<?php

declare(strict_types=1);

namespace Sylament\Forms\Components\TextInput\Actions;

use Sylament\Actions\Action;
use Sylament\Forms\Twig\FormsIconAlias;
use Symfony\Component\Translation\TranslatableMessage;

class HidePasswordAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'hidePassword';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(new TranslatableMessage('components.text_input.actions.hide_password.label', domain: 'sylament-forms'))
            ->icon($this->resolveIcon(FormsIconAlias::COMPONENTS_TEXT_INPUT_ACTIONS_HIDE_PASSWORD, 'heroicons:eye-slash-20-solid'))
            ->defaultColor('gray')
            ->liveComponentClickHandlerEnabled(false)
            ->extraAttributes([
                'data-action' => 'sylament--forms--text-input#conceal',
                'class' => 'sy-fo-text-input-hide-password',
            ], merge: true);
    }
}
