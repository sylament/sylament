<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Actions\Action;
use Sylament\Panels\Pages\Page;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Colors\Components\BadgeComponent;
use Sylament\Support\Icons\IconManager;
use Sylament\Tests\Fixtures\Panels\PaletteAPanelProvider;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page of the two palette panels rendering a primary button, a primary badge and the {@see PaletteAPanelProvider::ALIAS} icon,
 * with a header `stamp` action, labelled Stamp, whose icon resolves that alias when the action is built and which records into the
 * {@see HookLog} the alias and a primary badge's classes as it runs.
 */
#[AsLiveComponent]
final class PalettePage extends Page
{
    protected string $template = '@Fixtures/panels/palette-page.html.twig';

    private IconManager $icons;

    private ColorManager $colors;

    private HookLog $hookLog;

    #[Required]
    public function setPaletteServices(IconManager $icons, ColorManager $colors, HookLog $hookLog): void
    {
        $this->icons = $icons;
        $this->colors = $colors;
        $this->hookLog = $hookLog;
    }

    public function getHeaderActions(): array
    {
        $icon = $this->icons->resolve(PaletteAPanelProvider::ALIAS);

        return [
            Action::make('stamp')
                ->label('Stamp')
                ->icon(is_string($icon) ? $icon : 'support:star')
                ->action(function (): void {
                    $icon = $this->icons->resolve(PaletteAPanelProvider::ALIAS);

                    $this->hookLog->record(is_string($icon) ? $icon : 'none');
                    $this->hookLog->record(implode(' ', $this->colors->getComponentClasses(BadgeComponent::class, 'primary')));
                }),
        ];
    }

    /**
     * @return array{primary: string, brand: bool, button: list<string>, badge: list<string>, icon: string, action: string} what a render of this page shows of its panel's look:
     *                                                                                                                       the head's primary shade 500, whether it swaps a `brand` palette in, the button's and the badge's classes, and the titles of the alias icon and the `stamp` action's icon
     */
    public static function look(Crawler $page): array
    {
        $style = $page->filter('head style')->count() > 0 ? $page->filter('head style')->text() : '';
        $classes = static fn (string $selector): array => array_values(array_filter(explode(' ', (string) $page->filter($selector)->attr('class'))));

        return [
            'primary' => preg_match('/--sy-primary-500: ([^;]+);/', $style, $match) === 1 ? $match[1] : 'default',
            'brand' => str_contains($style, '.sy-color-brand'),
            'button' => $classes('[data-palette=button]'),
            'badge' => $classes('[data-palette=badge]'),
            'icon' => $page->filter('[data-palette=icon] title')->text(),
            'action' => $page->filter(Selectors::HEADER_ACTIONS)->count() > 0 ? $page->filter(Selectors::HEADER_ACTIONS . ' svg title')->text() : 'none',
        ];
    }
}
