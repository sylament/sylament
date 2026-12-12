<?php

declare(strict_types=1);

namespace App\Twig;

use Sylament\Actions\Action;
use Sylament\Actions\Twig\ActionsRenderHook;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\Template;
use Sylament\Support\Twig\ViewManager;

use function Sylament\Support\template;

final class EditModalRenderHookProvider extends RenderHookProvider
{
    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(
            ActionsRenderHook::MODAL_CUSTOM_CONTENT_BEFORE,
            function (array $data): ?Template {
                /** @var Action $action */
                $action = $data['action'];

                if ($action->getName() !== 'edit') {
                    return null;
                }

                return template('render-hooks/edit-note.html.twig');
            },
        );
    }
}

return EditModalRenderHookProvider::class;
