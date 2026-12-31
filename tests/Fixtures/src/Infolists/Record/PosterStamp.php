<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists\Record;

/**
 * An object a column holds that can be changed in place, and has a note its type does not store.
 */
class PosterStamp
{
    public ?string $note = null;

    public function __construct(public string $image = '') {}
}
