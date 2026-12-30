<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

/**
 * An object a page holds as a prop whose one path a client writes.
 */
class PosterDraft
{
    private string $image = '';

    public function getImage(): string
    {
        return $this->image;
    }

    public function setImage(string $image): void
    {
        $this->image = $image;
    }
}
