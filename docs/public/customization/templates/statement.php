<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Statement extends Page
{
    /**
     * @return array<string, scalar>
     */
    public function getExtraBodyAttributes(): array
    {
        return [
            'data-turbo' => 'false',
        ];
    }

    /**
     * @return array<string, scalar>
     */
    public function getExtraHtmlAttributes(): array
    {
        return [
            'class' => 'print-friendly',
        ];
    }
}

return Statement::class;
