<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists\Record;

/**
 * An object a column holds that can be changed in place.
 */
class PosterStamp
{
    public function __construct(public string $image = '') {}
}
