<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Receipt extends Page
{
    protected static string $layout = 'ReceiptLayout';

    /**
     * @return array<string, mixed>
     */
    public function getLayoutData(): array
    {
        return [
            'paperSize' => 'a5',
        ];
    }
}

return Receipt::class;
