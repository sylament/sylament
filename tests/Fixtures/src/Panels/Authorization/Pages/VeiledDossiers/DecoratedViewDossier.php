<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\VeiledDossiers;

use Sylament\Panels\Resources\Pages\Concerns\InteractsWithRecord;
use Sylament\Panels\Resources\Pages\Page;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The veiled dossiers' page under `view` under another heading; the `decorated_components` environment decorates
 * {@see ViewDossier} with it.
 */
#[AsLiveComponent]
#[When(env: 'decorated_components')]
#[AsDecorator(decorates: ViewDossier::class)]
final class DecoratedViewDossier extends Page
{
    use InteractsWithRecord;

    protected static string $resource = VeiledDossierResource::class;

    protected ?string $heading = 'Decorated dossier';

    /**
     * @param array<string, string> $parentRecords
     */
    public function mount(int|string $record, array $parentRecords = []): void
    {
        $this->mountRecord($record, $parentRecords);
    }
}
