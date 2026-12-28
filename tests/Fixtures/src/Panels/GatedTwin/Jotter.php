<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedTwin;

use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * An application's own component on the panel's live route, whose update hook writes what the browser typed.
 */
#[AsLiveComponent(name: 'Panels:Jotter', template: '@Fixtures/panels/jotter.html.twig', route: SylamentPanelsBundle::LIVE_ROUTE)]
final class Jotter
{
    use DefaultActionTrait;

    #[LiveProp(writable: true, onUpdated: 'recordNote')]
    public string $note = '';

    public function __construct(private readonly HookLog $hooks) {}

    public function recordNote(): void
    {
        $this->hooks->record("noted: {$this->note}");
    }
}
