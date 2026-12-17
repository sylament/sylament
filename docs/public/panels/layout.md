---
title: Layout
description: "Set a panel's content width, sidebar, top navigation, topbar and breadcrumbs."
---

A panel's layout is the frame its pages sit in, and the panels package (`sylament/panels`) provides it.
The frame holds a sidebar with the navigation, a topbar and the content area of the page.
The topbar runs across the top and holds the logo, global search and the user menu.
A wide screen is 64 rem or wider, and below it the sidebar is a drawer that a button opens.

Each layout setting is a method of `Panel`, which you call in a panel provider, as [Panel](panel.md) explains.
The example lets the pages of the metrics panel grow to the whole content area.

<Example name="panels/layout/wide" no-preview />

The shell of the panel's pages carries a class per choice of the sidebar's collapse, the topbar and the navigation.
[CSS classes and tokens](../customization/css.md#styling-the-panel-by-its-layout) lists them.

## Setting the content width

`maxContentWidth()` sets how wide the content area of the panel's pages grows, and `simplePageMaxContentWidth()` does the same for simple pages.
Both take a case of the `Width` enum.
A simple page is a page without the sidebar, and a page can set its own width with `$maxContentWidth`, which wins over the panel's.
[Pages](pages.md#setting-the-pages-width) explains a page's own width.
Without `maxContentWidth()`, the content grows to `Width::SevenExtraLarge`, and a simple page's to `Width::Large` without `simplePageMaxContentWidth()`.
The example limits the pages of the library panel to `Width::FiveExtraLarge` and its simple pages to `Width::Medium`.

<Example name="panels/layout/content-width" no-preview />

| Case | What it does |
| --- | --- |
| `ThreeExtraSmall`, `TwoExtraSmall`, `ExtraSmall`, `Small` | Limit the width to 16, 18, 20 and 24 rem |
| `Medium`, `Large`, `ExtraLarge`, `TwoExtraLarge` | Limit the width to 28, 32, 36 and 42 rem |
| `ThreeExtraLarge` to `SevenExtraLarge` | Limit the width to 48, 56, 64, 72 and 80 rem |
| `None` | Sets no maximum width |
| `Full` | Limits the width to the whole content area |
| `MinContent`, `MaxContent`, `FitContent` | Limit the width to the CSS `min-content`, `max-content` or `fit-content` size |
| `Prose` | Limits the width to 65 characters |
| `Container` | Limits the width to 40, 48, 64, 80 or 96 rem, as the screen's width reaches each breakpoint |
| `ScreenSmall` to `ScreenTwoExtraLarge` | Limit the width to 40, 48, 64, 80 and 96 rem, the breakpoints of Tailwind's screens |
| `Screen` | Fixes the content area over the whole viewport |

## Collapsing the sidebar on desktop

`sidebarCollapsibleOnDesktop()` lets the user collapse the sidebar to a narrow rail of icons on a wide screen.
The collapse and expand buttons sit at the start of the topbar, or in the sidebar's header on a panel without a topbar.
The browser keeps the user's choice and applies it before the page first paints.

On the rail, an item shows its icon alone, and its label stays as the browser's tooltip on hover and as text for screen readers.
The labels of groups and the badges of items are hidden.
A labeled group that has an icon opens as a dropdown that lists its items, and [Navigation](navigation.md#ordering-and-labeling-the-groups) explains a group's label and icon.

Neither collapse setting applies where no sidebar shows on a wide screen.
That is the case with `topNavigation()`, which [Moving the navigation to the topbar](#moving-the-navigation-to-the-topbar) explains.
It is also the case with `navigation(false)`, which [Navigation](navigation.md#building-the-navigation-yourself) explains.

`collapsedSidebarWidth()` sets the width of the rail as a CSS length, `4.5rem` by default.
The example lets the user collapse the sidebar of the warehouse panel to a rail 3.5 rem wide.

<Example name="panels/layout/rail" no-preview />

`sidebarFullyCollapsibleOnDesktop()` lets the user hide the sidebar altogether on a wide screen, in place of collapsing it to a rail.
While it is hidden, an expand button brings it back.
The button sits in the topbar, or at the top of the page on a panel without a topbar.
A panel that calls both settings gets the rail, because `sidebarCollapsibleOnDesktop()` cancels `sidebarFullyCollapsibleOnDesktop()`.
The example lets the user hide the sidebar of the archive panel.

<Example name="panels/layout/fully-collapsible" no-preview />

## Moving the navigation to the topbar

`topNavigation()` moves the panel's navigation from the sidebar into the topbar on a wide screen.
A labeled group becomes a dropdown in the topbar that holds the group's items.
The items of a group without a label show as links.
A labeled group that has an icon lists its items without their own icons.
On a narrow screen the sidebar stays, and it is the drawer that the topbar's menu button opens.
It needs the topbar.
A page of a panel that calls both `topNavigation()` and `topbar(false)` fails to render, with an error that names both settings.
The example puts the navigation of the members panel in its topbar.

<Example name="panels/layout/top-navigation" no-preview />

## Setting the sidebar width

`sidebarWidth()` sets the width of the sidebar as a CSS length, `18rem` by default.
The width applies to the sidebar on a wide screen and to the drawer on a narrow one.
The example gives the sidebar of the directory panel a width of `20rem`.

<Example name="panels/layout/sidebar-width" no-preview />

## Hiding the topbar

`topbar(false)` removes the topbar from the pages of the panel.
The sidebar then runs the full height of the page and takes over what the topbar held.
It shows the logo in its header, global search under it when the panel has one, and the user menu in a footer.
[Global search](global-search.md) explains the search.
On a narrow screen, a menu button above the page's content opens the drawer in place of the topbar's.
The example hides the topbar of the console panel.

<Example name="panels/layout/no-topbar" no-preview />

## Placing the user menu

The user menu sits last in the topbar, and at the bottom of the sidebar on a panel without a topbar.
`userMenu()` takes a `position`, `UserMenuPosition::Topbar` or `UserMenuPosition::Sidebar`, which puts the menu there whether or not the panel has a topbar.
`userMenu(false)` removes the menu.
The menu shows its account half, the user's name, the items and Sign out, only to a signed-in user.
[Installation](../getting-started/installation.md#naming-and-picturing-the-signed-in-user) explains the name and the avatar it shows.
The example puts the menu of the studio panel at the bottom of its sidebar, though the panel has a topbar.

<Example name="panels/layout/user-menu" no-preview />

## Hiding the breadcrumbs

`breadcrumbs(false)` hides the breadcrumbs that a page shows in its header, on every page of the panel.
The pages of a resource fill the trail by default, as [Resources](resources.md#labeling-the-breadcrumbs) explains.
A page of your own fills it with `getBreadcrumbs()`, as [Pages](pages.md#adding-breadcrumbs) explains.
A page with no heading, subheading or header actions then draws no header at all.
The example turns the breadcrumbs off on the learning panel.

<Example name="panels/layout/no-breadcrumbs" no-preview />
