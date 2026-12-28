<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig;

use Sylament\Support\Twig\SupportIconAlias;

class PanelsIconAlias
{
    public const string AUTH_PASSWORD_RESET_REQUEST_ACTIONS_LOGIN = 'pages.password-reset.request-password-reset.actions.login';

    public const string AUTH_PASSWORD_RESET_REQUEST_ACTIONS_LOGIN_RTL = 'pages.password-reset.request-password-reset.actions.login.rtl';

    public const string GLOBAL_SEARCH_FIELD = 'global-search.field';

    public const string PAGES_DASHBOARD_NAVIGATION_ITEM = 'pages.dashboard.navigation-item';

    public const string RESOURCES_PAGES_EDIT_RECORD_NAVIGATION_ITEM = 'resources.pages.edit-record.navigation-item';

    public const string RESOURCES_PAGES_MANAGE_RELATED_RECORDS_NAVIGATION_ITEM = 'resources.pages.manage-related-records.navigation-item';

    public const string SIDEBAR_COLLAPSE_BUTTON = 'sidebar.collapse-button';

    public const string SIDEBAR_EXPAND_BUTTON = 'sidebar.expand-button';

    public const string SIDEBAR_GROUP_COLLAPSE_BUTTON = 'sidebar.group.collapse-button';

    public const string SUB_NAVIGATION_MOBILE_MENU_BUTTON = 'sub-navigation.mobile-menu.button';

    public const string THEME_SWITCHER_DARK_BUTTON = SupportIconAlias::THEME_SWITCHER_DARK_BUTTON;

    public const string THEME_SWITCHER_LIGHT_BUTTON = SupportIconAlias::THEME_SWITCHER_LIGHT_BUTTON;

    public const string THEME_SWITCHER_SYSTEM_BUTTON = SupportIconAlias::THEME_SWITCHER_SYSTEM_BUTTON;

    public const string TOPBAR_GROUP_TOGGLE_BUTTON = 'topbar.group.toggle-button';

    public const string TOPBAR_OPEN_SIDEBAR_BUTTON = 'topbar.open-sidebar-button';

    public const string USER_MENU_LOGOUT_BUTTON = 'user-menu.logout-button';

    public const string USER_MENU_PROFILE_ITEM = 'user-menu.profile-item';

    public const string USER_MENU_TRIGGER = 'user-menu.trigger';
}
