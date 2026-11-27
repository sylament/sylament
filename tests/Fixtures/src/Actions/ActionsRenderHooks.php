<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions;

use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\Twig\ActionsRenderHook;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\ViewManager;

/**
 * The actions area's app-wide hooks: one at each action-modal position, scoped to {@see RenderHooksHost} so no other
 * host's modal shows them, each naming its position and the action its data carries.
 */
final class ActionsRenderHooks extends RenderHookProvider
{
    public function renderHooks(ViewManager $view): void
    {
        foreach ([
            ActionsRenderHook::MODAL_CUSTOM_CONTENT_BEFORE,
            ActionsRenderHook::MODAL_CUSTOM_CONTENT_AFTER,
            ActionsRenderHook::MODAL_SCHEMA_BEFORE,
            ActionsRenderHook::MODAL_SCHEMA_AFTER,
            ActionsRenderHook::MODAL_CUSTOM_CONTENT_FOOTER_BEFORE,
            ActionsRenderHook::MODAL_CUSTOM_CONTENT_FOOTER_AFTER,
        ] as $name) {
            $view->registerRenderHook($name, static fn (array $data): string => sprintf('<p data-hook="%s">%s</p>', $name, self::actionName($data)), scopes: RenderHooksHost::class);
        }
    }

    /**
     * @param array<mixed> $data
     */
    private static function actionName(array $data): string
    {
        $action = $data['action'] ?? null;

        if (!$action instanceof Action) {
            throw new LogicException('The action-modal hook received no action in its data.');
        }

        return htmlspecialchars($action->getName());
    }
}
