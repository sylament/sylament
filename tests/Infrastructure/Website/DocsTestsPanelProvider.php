<?php

declare(strict_types=1);

namespace Sylament\Tests\Infrastructure\Website;

use App\Sylament\Pages\Moderation;
use App\Sylament\Pages\RegisterEmployee;
use App\Sylament\Pages\Settings;
use App\Sylament\Resources\Posts\PostResource;
use App\Sylament\Resources\Posts\TabbedPostResource;
use App\Sylament\Resources\PostSections\PostSectionResource;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * The default panel of an application that followed Installation, holding the resources and pages
 * the panels tests mount; the docs kernel serves none, only a panel per framed example.
 */
final class DocsTestsPanelProvider extends PanelProvider
{
    /**
     * Every resource a test of `panels/testing.md` mounts a page or a relation manager of.
     */
    public const array RESOURCES = [
        PostResource::class,
        PostSectionResource::class,
        TabbedPostResource::class,
    ];

    /**
     * Every page of the application's own a test of `panels/testing.md` mounts.
     */
    public const array PAGES = [
        Dashboard::class,
        Moderation::class,
        Settings::class,
    ];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->default()
            ->login()
            ->registration(RegisterEmployee::class)
            ->resources(self::RESOURCES)
            ->pages(self::PAGES);
    }
}
