<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\RenderHook;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Support\Twig\ViewManager;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveListener;

/**
 * A page whose body renders the `fixture::panel` hook and a text naming the current panel from
 * a partial, and whose two `fixture-batch` listeners each record what that hook renders while
 * they run into the {@see HookLog}, so one emit runs them through a batch.
 */
#[AsLiveComponent]
final class HookedPage extends Page
{
    private ViewManager $view;

    private HookLog $hookLog;

    #[Required]
    public function setRenderHookServices(ViewManager $view, HookLog $hookLog): void
    {
        $this->view = $view;
        $this->hookLog = $hookLog;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make('fixture::panel'),
            Text::make('')->template('@Fixtures/panels/current-panel.html.twig'),
        ]);
    }

    #[LiveListener('fixture-batch')]
    public function recordFirst(): void
    {
        $this->hookLog->record((string) $this->view->renderHook('fixture::panel'));
    }

    #[LiveListener('fixture-batch')]
    public function recordSecond(): void
    {
        $this->hookLog->record((string) $this->view->renderHook('fixture::panel'));
    }
}
