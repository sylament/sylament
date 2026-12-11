<?php

declare(strict_types=1);

namespace App\Search;

use App\Directory\StaffDirectory;
use Sylament\Panels\GlobalSearch\GlobalSearchResult;
use Sylament\Panels\GlobalSearch\GlobalSearchResults;
use Sylament\Panels\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class StaffGlobalSearchProvider implements GlobalSearchProvider
{
    public function __construct(
        private StaffDirectory $staff,
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    public function getResults(string $query): GlobalSearchResults
    {
        $results = [];

        foreach ($this->staff->search($query) as $id => $name) {
            $results[] = new GlobalSearchResult(
                title: $name,
                url: $this->urlGenerator->generate('app_staff_show', [
                    'id' => $id,
                ]),
                details: [
                    'Directory ID' => $id,
                ],
            );
        }

        if ($results === []) {
            return GlobalSearchResults::make();
        }

        return GlobalSearchResults::make()
            ->category('Staff', $results);
    }
}

return StaffGlobalSearchProvider::class;
