<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Resources\Probed;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A list page that shows its form itself, listing it among its schemas.
 */
#[AsLiveComponent]
final class ListShownFormArticles extends ListProbedArticles
{
    public function schemas(): array
    {
        return [...parent::schemas(), 'form'];
    }
}
