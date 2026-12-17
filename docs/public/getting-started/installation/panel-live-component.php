<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Sylament\Panels\SylamentPanelsBundle;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(route: SylamentPanelsBundle::LIVE_ROUTE)]
final class PostNote
{
    use DefaultActionTrait;

    #[LiveProp(writable: true)]
    public string $note = '';

    #[LiveAction]
    public function clear(): void
    {
        $this->note = '';
    }
}

return PostNote::class;
