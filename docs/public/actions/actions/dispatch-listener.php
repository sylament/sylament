<?php

declare(strict_types=1);

namespace App\Twig\Components;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class PublishedPostLog
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $lastChannel = '';

    #[LiveListener('postPublished')]
    public function onPostPublished(#[LiveArg] string $channel): void
    {
        $this->lastChannel = $channel;
    }
}

return PublishedPostLog::class;
