<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig;

class PanelsRenderHook
{
    public const string BODY_END = 'panels::body.end';

    public const string BODY_START = 'panels::body.start';

    public const string CONTENT_AFTER = 'panels::content.after';

    public const string CONTENT_BEFORE = 'panels::content.before';

    public const string CONTENT_END = 'panels::content.end';

    public const string CONTENT_START = 'panels::content.start';

    public const string FOOTER = 'panels::footer';

    public const string GLOBAL_SEARCH_AFTER = 'panels::global-search.after';

    public const string GLOBAL_SEARCH_BEFORE = 'panels::global-search.before';

    public const string GLOBAL_SEARCH_END = 'panels::global-search.end';

    public const string GLOBAL_SEARCH_START = 'panels::global-search.start';

    public const string HEAD_END = 'panels::head.end';

    public const string HEAD_START = 'panels::head.start';

    public const string LAYOUT_END = 'panels::layout.end';

    public const string LAYOUT_START = 'panels::layout.start';

    public const string SCRIPTS_AFTER = 'panels::scripts.after';

    public const string SCRIPTS_BEFORE = 'panels::scripts.before';

    public const string SIDEBAR_FOOTER = 'panels::sidebar.footer';

    public const string SIDEBAR_LOGO_AFTER = 'panels::sidebar.logo.after';

    public const string SIDEBAR_LOGO_BEFORE = 'panels::sidebar.logo.before';

    public const string SIDEBAR_START = 'panels::sidebar.start';

    public const string SIDEBAR_NAV_END = 'panels::sidebar.nav.end';

    public const string SIDEBAR_NAV_START = 'panels::sidebar.nav.start';

    public const string SIMPLE_LAYOUT_END = 'panels::simple-layout.end';

    public const string SIMPLE_LAYOUT_START = 'panels::simple-layout.start';

    public const string STYLES_AFTER = 'panels::styles.after';

    public const string STYLES_BEFORE = 'panels::styles.before';

    public const string TOPBAR_AFTER = 'panels::topbar.after';

    public const string TOPBAR_BEFORE = 'panels::topbar.before';

    public const string TOPBAR_END = 'panels::topbar.end';

    public const string TOPBAR_LOGO_AFTER = 'panels::topbar.logo.after';

    public const string TOPBAR_LOGO_BEFORE = 'panels::topbar.logo.before';

    public const string TOPBAR_START = 'panels::topbar.start';

    public const string USER_MENU_AFTER = 'panels::user-menu.after';

    public const string USER_MENU_BEFORE = 'panels::user-menu.before';
}
