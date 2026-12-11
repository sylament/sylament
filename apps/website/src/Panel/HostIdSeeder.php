<?php

declare(strict_types=1);

namespace Sylament\Website\Panel;

use Sylament\Panels\CurrentPanel;
use Sylament\Panels\Panel;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\UX\TwigComponent\Event\PreMountEvent;

/**
 * Seeds the host ids of each live component a docs panel's request mounts, the page and a host nested in
 * it (a relation manager), from the panel's example and the component's name, in front of the mount data,
 * so a frame compiles to the same document every time; a host id is random per mount otherwise.
 */
final readonly class HostIdSeeder implements EventSubscriberInterface
{
    private const array HOST_IDS = ['actionsHostId', 'schemasHostId', 'tableHostId'];

    public function __construct(
        private CurrentPanel $currentPanel,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [PreMountEvent::class => 'onPreMount'];
    }

    public function onPreMount(PreMountEvent $event): void
    {
        $panel = $this->currentPanel->get();

        if (! $panel instanceof Panel) {
            return;
        }

        $component = $event->getComponent();
        $hostId = preg_replace('/[^A-Za-z0-9_-]/', '_', $panel->getId()) . '_' . hash('xxh32', $event->getMetadata()?->getName() ?? $component::class);
        $seeds = [];

        // Only a property the component declares takes the seed; any other key would print as an attribute.
        foreach (self::HOST_IDS as $property) {
            if (property_exists($component, $property)) {
                $seeds[$property] = $hostId;
            }
        }

        $event->setData([...$seeds, ...$event->getData()]);
    }
}
