<?php

declare(strict_types=1);

namespace Sylament\Panels\EventListener;

use Sylament\Panels\Concerns\BelongsToPanel;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\Panel;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Panels\Twig\Components\GlobalSearch;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Symfony\UX\TwigComponent\Event\PostMountEvent;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;
use Symfony\UX\TwigComponent\MountedComponent;

/**
 * Carries the current panel through the live requests of a live component that has no `panelId` prop of its own
 * (an application's), as `BelongsToPanel` does for a page: the mount stamps the panel's id into the component's
 * attributes, which UX signs into the props the browser sends back, and the first live request's controller event
 * makes that panel current and boots it, once UX has checked the signature.
 *
 * A component on the live route is stamped the same way with the path of the page it mounts in, the global search with
 * its panel's home path, which `LivePagePathGuard` compares a live request's path with.
 *
 * @internal
 */
class RestoreLiveComponentPanelListener
{
    public const string ATTRIBUTE = 'data-sy-panel';

    public const string PAGE_ATTRIBUTE = 'data-sy-page';

    /**
     * @var array<class-string, bool>
     */
    private array $belongsToPanel = [];

    public function __construct(
        private readonly CurrentPanel $currentPanel,
        private readonly RequestStack $requests,
        private readonly LivePagePathListener $pagePaths,
    ) {}

    public function stamp(PostMountEvent $event): void
    {
        $metadata = $event->getMetadata();

        if ($metadata?->get('live', false) !== true) {
            return;
        }

        $data = $event->getData();
        $stamped = $data;

        if ($metadata->get('route') === SylamentPanelsBundle::LIVE_ROUTE && ! array_key_exists(self::PAGE_ATTRIBUTE, $data)) {
            $component = $event->getComponent();
            $pagePath = $component instanceof GlobalSearch
                ? $this->pagePaths->readHomePagePath($component->getPanel())[0] ?? null
                : $this->requests->getCurrentRequest()?->attributes->get(LivePagePathListener::PAGE_PATH_ATTRIBUTE)
                    ?? $this->requests->getMainRequest()?->attributes->get(LivePagePathListener::PAGE_PATH_ATTRIBUTE);

            if (is_string($pagePath)) {
                $stamped[self::PAGE_ATTRIBUTE] = $pagePath;
            }
        }

        if (! array_key_exists(self::ATTRIBUTE, $data) && ! $this->belongsToPanel($event->getComponent())) {
            $panel = $this->currentPanel->get();

            if ($panel instanceof Panel) {
                $stamped[self::ATTRIBUTE] = $panel->getId();
            }
        }

        if ($stamped !== $data) {
            $event->setData($stamped);
        }
    }

    /**
     * Runs after UX has put the props, these attributes among them, into the component's `data-live-props-value`, so the root element need not print them too.
     */
    public function hide(PreRenderEvent $event): void
    {
        $key = $event->getMetadata()->getAttributesVar();
        $variables = $event->getVariables();
        $attributes = $variables[$key] ?? null;

        if (! $attributes instanceof ComponentAttributes) {
            return;
        }

        $stamps = array_values(array_filter([self::ATTRIBUTE, self::PAGE_ATTRIBUTE], $attributes->has(...)));

        if ($stamps === []) {
            return;
        }

        $variables[$key] = $attributes->without(...$stamps);
        $event->setVariables($variables);
    }

    public function restore(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        $mounted = $request->attributes->get('_mounted_component');

        if (! $mounted instanceof MountedComponent || $request->attributes->has('_sylament_panel')) {
            return;
        }

        $panelId = $mounted->getAttributes()->all()[self::ATTRIBUTE] ?? null;

        if (! is_string($panelId)) {
            return;
        }

        $this->currentPanel->restore($panelId);
        $this->currentPanel->boot();
    }

    private function belongsToPanel(object $component): bool
    {
        return $this->belongsToPanel[$component::class] ??= $this->usesBelongsToPanel($component::class);
    }

    /**
     * @param class-string $class
     */
    private function usesBelongsToPanel(string $class): bool
    {
        foreach ([$class, ...array_values(class_parents($class) ?: [])] as $candidate) {
            $traits = class_uses($candidate) ?: [];

            while ($traits !== []) {
                if (isset($traits[BelongsToPanel::class])) {
                    return true;
                }

                $traits = array_merge(...array_map(static fn(string $trait): array => class_uses($trait) ?: [], array_keys($traits)));
            }
        }

        return false;
    }
}
