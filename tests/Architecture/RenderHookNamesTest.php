<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use LogicException;
use Sylament\Tests\Architecture\Source\RenderHookNames;
use Sylament\Tests\Architecture\Translations\PlantedPackages;

/**
 * Architectural convention test matching render-hook constants to render positions: every constant of a package's
 * `src/Twig/*RenderHook.php` is rendered by a `sy_render_hook('…')` literal in a template or a
 * `RenderHook::make(<X>RenderHook::NAME)` in PHP, and every literal a template passes names a constant, so no constant
 * compiles without rendering and no typo renders nothing; the reasoning is in docs/progress/support/view-manager.md.
 */

it('renders every render-hook constant and passes no hook name that is not one', function (): void {
    $packages = RenderHookNames::packagesDirectory();

    expect(RenderHookNames::unrendered($packages))->toBe([])
        ->and(RenderHookNames::unknown($packages))->toBe([]);
});

it('spots a constant nothing renders, a commented-out render included, and a literal no constant carries', function (): void {
    $packages = PlantedPackages::plant([
        'panels/src/Twig/PanelsRenderHook.php' => "<?php\n\nclass PanelsRenderHook\n{\n    public const string BODY_START = 'panels::body.start';\n\n    public const string FOOTER = 'panels::footer';\n\n    public const string SIDEBAR_FOOTER = 'panels::sidebar.footer';\n}\n",
        'panels/src/Pages/Dashboard.php' => "<?php\n\nRenderHook::make(PanelsRenderHook::FOOTER);\n",
        'panels/templates/partials/Document/index.html.twig' => "{{ sy_render_hook('panels::body.start', scopes: renderHookScopes) }}\n{% if sy_has_render_hook(\"panels::body.strat\") %}{% endif %}\n{{ sy_render_hook(hook) }}\n{# {{ sy_render_hook('panels::sidebar.footer') }} #}\n",
    ]);

    expect(RenderHookNames::unrendered($packages))->toBe(['PanelsRenderHook::SIDEBAR_FOOTER (panels::sidebar.footer)'])
        ->and(RenderHookNames::unknown($packages))->toBe(['panels/templates/partials/Document/index.html.twig: panels::body.strat']);
});

it('refuses a constant whose value it cannot read, by name, in both directions', function (string $declaration): void {
    $packages = PlantedPackages::plant([
        'panels/src/Twig/PanelsRenderHook.php' => "<?php\n\nclass PanelsRenderHook\n{\n    public const string BODY_START = 'panels::body.start';\n\n    {$declaration}\n}\n",
    ]);

    expect(static fn (): array => RenderHookNames::unrendered($packages))->toThrow(LogicException::class, 'PanelsRenderHook::FOOTER')
        ->and(static fn (): array => RenderHookNames::unknown($packages))->toThrow(LogicException::class, 'PanelsRenderHook::FOOTER');
})->with([
    'double-quoted' => ['public const string FOOTER = "panels::footer";'],
    'computed' => ["public const string FOOTER = self::BODY_START . '.footer';"],
    'typed other than string' => ['public const int FOOTER = 1;'],
]);
