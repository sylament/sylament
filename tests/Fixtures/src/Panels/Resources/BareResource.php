<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources;

use Sylament\Panels\Resources\Resource;

/**
 * A registered resource that declares nothing, not even its record class, that no panel lists, and that a case may extend.
 */
class BareResource extends Resource {}
