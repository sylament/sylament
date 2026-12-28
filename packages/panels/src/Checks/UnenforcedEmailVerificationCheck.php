<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;
use Throwable;

/**
 * Judges a page that asks for a verified email address on a panel that never verifies one, which the gate lets through.
 * A check and no exception, since `Panel::configureUsing()` may spread the setting over every panel.
 *
 * @internal
 */
class UnenforcedEmailVerificationCheck implements Check
{
    public function __construct(private readonly ResourceRegistry $resources) {}

    public function getSubject(): string
    {
        return 'email verification requirement';
    }

    public function check(CheckContext $context): iterable
    {
        $context = PanelCheckContext::of($context);
        // The route loader reads every resource too, so one that cannot be read is the routes' failure, reported once.
        $context->getRoutes();

        foreach ($context->getPanels() as $id => $panel) {
            if ($panel->hasEmailVerification()) {
                continue;
            }

            $asking = array_values(array_filter($this->getPages($panel), fn(string $page): bool => $this->asksForVerifiedEmail($page, $panel)));

            if ($asking === []) {
                continue;
            }

            yield new Finding(
                Severity::Error,
                sprintf(
                    'Panel "%s" does not switch emailVerification() on, yet %s asks for a verified email address, so it reads as gated and is not.',
                    $id,
                    count($asking) === 1 ? $asking[0] : sprintf('%s (and %d more)', $asking[0], count($asking) - 1),
                ),
                'Call emailVerification() on the panel, or remove requiresEmailVerification() and each isEmailVerificationRequired() that answers true; a panel that switches verification off on purpose calls emailVerification(null, isRequired: false).',
            );
        }
    }

    /**
     * @return list<class-string<Page>> the panel's pages, its resources' and its profile page
     */
    private function getPages(Panel $panel): array
    {
        $pages = $panel->getPages();

        foreach ($panel->getResources() as $resource) {
            foreach ($this->resources->get($resource)->getPages() as $registration) {
                $pages[] = $registration->page;
            }
        }

        if ($panel->hasProfile()) {
            $pages[] = (string) $panel->getProfilePage();
        }

        return array_values(array_filter(array_unique($pages), static fn(string $page): bool => is_subclass_of($page, Page::class)));
    }

    /**
     * @param class-string<Page> $page
     */
    private function asksForVerifiedEmail(string $page, Panel $panel): bool
    {
        try {
            return $page::isEmailVerificationRequired($panel);
        } catch (Throwable) {
            // A condition written for a request may fail outside one, and then the check cannot tell.
            return false;
        }
    }
}
