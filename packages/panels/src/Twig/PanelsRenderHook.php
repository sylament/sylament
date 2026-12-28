<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig;

class PanelsRenderHook
{
    public const string AUTH_LOGIN_FORM_AFTER = 'panels::auth.login.form.after';

    public const string AUTH_LOGIN_FORM_BEFORE = 'panels::auth.login.form.before';

    public const string AUTH_PASSWORD_RESET_REQUEST_FORM_AFTER = 'panels::auth.password-reset.request.form.after';

    public const string AUTH_PASSWORD_RESET_REQUEST_FORM_BEFORE = 'panels::auth.password-reset.request.form.before';

    public const string AUTH_PASSWORD_RESET_RESET_FORM_AFTER = 'panels::auth.password-reset.reset.form.after';

    public const string AUTH_PASSWORD_RESET_RESET_FORM_BEFORE = 'panels::auth.password-reset.reset.form.before';

    public const string AUTH_REGISTER_FORM_AFTER = 'panels::auth.register.form.after';

    public const string AUTH_REGISTER_FORM_BEFORE = 'panels::auth.register.form.before';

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

    public const string PAGE_END = 'panels::page.end';

    public const string PAGE_HEADER_ACTIONS_AFTER = 'panels::page.header.actions.after';

    public const string PAGE_HEADER_ACTIONS_BEFORE = 'panels::page.header.actions.before';

    public const string PAGE_HEADER_HEADING_AFTER = 'panels::page.header.heading.after';

    public const string PAGE_HEADER_HEADING_BEFORE = 'panels::page.header.heading.before';

    public const string PAGE_START = 'panels::page.start';

    public const string PAGE_SUB_NAVIGATION_MOBILE_MENU_AFTER = 'panels::page.sub-navigation.module-menu.after';

    public const string PAGE_SUB_NAVIGATION_MOBILE_MENU_BEFORE = 'panels::page.sub-navigation.module-menu.before';

    public const string PAGE_SUB_NAVIGATION_SIDEBAR_AFTER = 'panels::page.sub-navigation.sidebar.after';

    public const string PAGE_SUB_NAVIGATION_SIDEBAR_BEFORE = 'panels::page.sub-navigation.sidebar.before';

    public const string PAGE_SUB_NAVIGATION_START_AFTER = 'panels::page.sub-navigation.start.after';

    public const string PAGE_SUB_NAVIGATION_START_BEFORE = 'panels::page.sub-navigation.start.before';

    public const string PAGE_SUB_NAVIGATION_TOP_AFTER = 'panels::page.sub-navigation.top.after';

    public const string PAGE_SUB_NAVIGATION_TOP_BEFORE = 'panels::page.sub-navigation.top.before';

    public const string PAGE_SUB_NAVIGATION_END_AFTER = 'panels::page.sub-navigation.end.after';

    public const string PAGE_SUB_NAVIGATION_END_BEFORE = 'panels::page.sub-navigation.end.before';

    public const string RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER = 'panels::resource.pages.list-records.table.after';

    public const string RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE = 'panels::resource.pages.list-records.table.before';

    public const string RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_AFTER = 'panels::resource.pages.manage-related-records.table.after';

    public const string RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE = 'panels::resource.pages.manage-related-records.table.before';

    public const string RESOURCE_RELATION_MANAGER_AFTER = 'panels::resource.relation-manager.after';

    public const string RESOURCE_RELATION_MANAGER_BEFORE = 'panels::resource.relation-manager.before';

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

    public const string SIMPLE_PAGE_END = 'panels::simple-page.end';

    public const string SIMPLE_PAGE_START = 'panels::simple-page.start';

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

    public const string USER_MENU_PROFILE_AFTER = 'panels::user-menu.profile.after';

    public const string USER_MENU_PROFILE_BEFORE = 'panels::user-menu.profile.before';
}
