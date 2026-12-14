<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class PostAnnouncer
{
    use ComponentToolsTrait;
    use DefaultActionTrait;

    #[LiveAction]
    public function announce(): void
    {
        $this->emit('postPublished', [
            'channel' => 'newsletter',
        ]);
        $this->dispatchBrowserEvent('post-announced', [
            'channel' => 'newsletter',
        ]);
    }
}

return PostAnnouncer::class;
