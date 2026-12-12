<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class SavedPostCounter
{
    use DefaultActionTrait;

    #[LiveProp]
    public int $lastPostId = 0;

    #[LiveListener('postSaved')]
    public function onPostSaved(#[LiveArg] int $id): void
    {
        $this->lastPostId = $id;
    }
}

return SavedPostCounter::class;
