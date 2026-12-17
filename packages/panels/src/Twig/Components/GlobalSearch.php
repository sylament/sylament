<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig\Components;

use Sylament\Panels\Concerns\BelongsToPanel;
use Sylament\Panels\GlobalSearch\GlobalSearchProviderRegistry;
use Sylament\Panels\GlobalSearch\GlobalSearchResult;
use Sylament\Panels\GlobalSearch\GlobalSearchResults;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\SylamentPanelsBundle;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Twig\Markup;

#[AsLiveComponent(
    name: 'SylamentPanels:GlobalSearch',
    template: '@SylamentPanels/components/GlobalSearch/index.html.twig',
    route: SylamentPanelsBundle::LIVE_ROUTE,
)]
class GlobalSearch
{
    use BelongsToPanel;
    use DefaultActionTrait;

    #[LiveProp(writable: true)]
    public ?string $search = '';

    public function __construct(
        private readonly PanelRegistry $panels,
        private readonly GlobalSearchProviderRegistry $providers,
        private readonly TranslatorInterface $translator,
    ) {}

    public function mount(): void
    {
        $this->panelId = $this->getPanelId() ?? $this->panels->getDefault()->getId();
    }

    public function getPanel(): Panel
    {
        return $this->panels->get($this->panelId) ?? $this->panels->getDefault();
    }

    /**
     * `null` is "nothing was searched for", which is what keeps the results
     * panel out of the markup entirely — an empty `GlobalSearchResults` is a
     * search that found nothing and renders the no-results message.
     */
    public function getResults(): ?GlobalSearchResults
    {
        $search = mb_trim($this->search ?? '');

        if ($search === '') {
            return null;
        }

        $providerClass = $this->getPanel()->getGlobalSearchProviderClass();

        if ($providerClass === null) {
            return null;
        }

        $results = $this->providers->get($providerClass)->getResults($search);

        if (! $results instanceof GlobalSearchResults) {
            return null;
        }

        $translated = clone $results;

        foreach ($results->getCategories() as $category => $categoryResults) {
            $translated->category($category, array_map($this->translateResult(...), $categoryResults));
        }

        return $translated;
    }

    /**
     * A result is built with `new` by a resource or a provider of the application's own, so no translator sits on it:
     * what it holds is translated here, where the component reads it. A result holding no message is handed on as it
     * is, so a provider's own subclass and its non-text detail values survive.
     */
    private function translateResult(GlobalSearchResult $result): GlobalSearchResult
    {
        $hasMessage = $result->title instanceof TranslatableInterface
            || array_filter($result->details, static fn(mixed $detail): bool => $detail instanceof TranslatableInterface) !== [];

        if (! $hasMessage) {
            return $result;
        }

        return new GlobalSearchResult(
            title: $this->translate($result->title),
            url: $result->url,
            details: array_map(fn(TranslatableInterface|string $detail): string => $detail instanceof TranslatableInterface ? $detail->trans($this->translator) : $detail, $result->details),
            actions: $result->actions,
        );
    }

    private function translate(string|Markup|TranslatableInterface $text): string|Markup
    {
        return $text instanceof TranslatableInterface ? $text->trans($this->translator) : $text;
    }
}
