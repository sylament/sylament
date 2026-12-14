---
title: Notification
description: Show the user a short message in a corner of the page after your code runs.
---

`Notification` is a short message that appears in a corner of the page and closes by itself, and the notifications package (`sylament/notifications`) provides it.

Create one with `Notification::make()`, set its text with `title()` and show it with `send()`.
The page that shows it must render the notifications tag, which [Showing notifications on a page](#showing-notifications-on-a-page) explains.
The example sends the notification from the `action()` closure of an `Action` of the actions package (`sylament/actions`), as [Action features](../actions/actions.md#running-code-when-the-action-is-clicked) explains.
A click on its Publish post button shows a "Post published" notification.

<Example name="notifications/notification/simple" />

The closure only sends the notification, where an application publishes the post before it.
The docs page renders the notifications tag itself, so the notification appears in its corner.

## Showing notifications on a page

`<twig:SylamentNotifications:Notifications />` is the Twig component of the notifications package that draws the notifications you send.
It stacks them in a corner of the page.
A panel draws it on every page.

Outside a panel, write it once in your layout, after the content, because it shows the notifications sent before it renders.
The example puts the tag after the content block of a base layout.

<Example name="notifications/notification/layout" no-preview />

The docs page already draws the tag, so the example has no preview.

The stylesheet that `sylament_styles()` links styles the stack, as [Themes](../styling/themes.md#linking-sylaments-styles-outside-a-panel) explains.

A notification sent by a controller shows once, when a page renders the tag.
A notification sent by an action of one of Symfony's [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) shows in the same response, with no reload.
[Rendering a schema in a Live Component](../live-components/schemas.md) explains how to build one that renders a schema.

Rendering the tag reads the session, so the application needs sessions.
On a route marked `_stateless` the tag reads none, and the notifications wait for the next page that renders it.
For a visitor who has a session, reading it makes Symfony send the page as private with `max-age=0`, so do not render the tag on a page you cache publicly.

> [!WARNING]
> A Live Component action that sends a notification on a page without the tag loses it, with no error.
> A notification sent by a controller waits in the session until a page with the tag renders.

`Notifications::alignment()` and `Notifications::verticalAlignment()` set the default placement of every stack, the one a panel draws included, from an `Alignment` and a `VerticalAlignment` case.
The `alignment` and `verticalAlignment` props of a tag override the default for that tag.
Call them in a service that implements `ConfiguresDefaults`, as [Global settings](../support/global-settings.md) explains.
The example moves every stack to the bottom left of the page.

<Example name="notifications/notification/placement" no-preview />

| Prop | What it does |
| --- | --- |
| `alignment` | Sets the stack's side of the page as `Alignment::Start`, `Left`, `Center`, `End` or `Right`, or their strings. The default is `'right'`, which `Notifications::alignment()` changes. In a right-to-left page, `left` and `right` swap sides with the rest of the page |
| `verticalAlignment` | Sets where the stack sits, as `VerticalAlignment::Start` for the top, `Center` for the middle and `End` for the bottom, or their strings. The default is `'start'`, which `Notifications::verticalAlignment()` changes |

## Setting the status

`success()`, `info()`, `warning()` and `danger()` give a notification a status, which draws an icon in the status's color.
A `danger()` notification is announced by a screen reader at once, and the others politely.

[Icons](../styling/icons.md#aliases-of-the-notifications-package) lists the aliases that replace the four icons.

The example draws a row of four buttons, and a click on each shows a notification of that status.

<Example name="notifications/notification/status" />

Each closure only sends its notification, where an application does its work before it.

| Method | What it does |
| --- | --- |
| `status()` | Sets the status from its name, such as `'danger'`, for a status chosen in code, which `success()`, `info()`, `warning()` and `danger()` call |

## Writing the title and the body

`title()` sets the heading of a notification and `body()` the text under it.
Both go through Symfony's [HTML Sanitizer](https://symfony.com/doc/current/html_sanitizer.html), so they keep safe HTML such as `<strong>` and links.
The sanitizer removes scripts, `class` and `style` attributes, and the address of a relative link.

A message made by Symfony's `t()` is translated when you send the notification, in the locale of the request that sends it, as [Text](../support/text.md#translating-a-text) explains.

The example gives a scheduled-post notification a body with a bold date, and the user reads the title with the body under it.

<Example name="notifications/notification/body" />

The closure only sends the notification, where an application schedules the post before it.

> [!WARNING]
> Text a user entered keeps its links and images in a title or a body.
> The sanitizer cleans the HTML and does not escape it, so escape such text with `htmlspecialchars()` first.

## Making a notification persistent

`persistent()` keeps a notification on the page until the user closes it with its close button.
Without it, a notification closes itself after six seconds, and its time stops while the pointer is over it.
The example sends an Export ready notification that stays until the user clicks its close button.

<Example name="notifications/notification/persistent" />

The closure only sends the notification, where an application builds the export before it.

| Method | What it does |
| --- | --- |
| `duration()` | Sets how long the notification shows, in milliseconds; `duration(null)` makes it persistent |
| `seconds()` | Sets the duration in seconds, and takes a fraction such as `2.5` |

## Adding actions to a notification

`actions()` draws actions of the actions package under the text of a notification, as small links.
An `ActionGroup`, which [Action group](../actions/action-group.md) explains, draws a small link that opens its dropdown.

A notification carries no `action()` closure and no modal, so give each action `url()`, `dispatch()` or `close()`.
[Action features](../actions/actions.md#opening-a-url) explains `url()`, [Action features](../actions/actions.md#dispatching-a-live-component-event) `dispatch()` and [Action features](../actions/actions.md#closing-the-modal-or-the-notification) `close()`.
A click on an action with only an `action()` closure never runs that closure.

The example gives the notification a View post link that opens in a new tab and a Dismiss link that closes it.

<Example name="notifications/notification/actions" />

The closure only sends the notification, where an application publishes the post before it.

## Sending a notification before a redirect

`send()` in a Symfony [Controller](https://symfony.com/doc/current/controller.html) stores the notification in the session.
The page the redirect opens shows it once, when that page renders the tag.
`send()` needs the session of a request, so a console command or a message that a Messenger worker handles cannot send.
The example is a controller that sends a Post published notification and redirects to the post list, where an application publishes the post before it.

<Example name="notifications/notification/redirect" no-preview />

## Changing the icon

`icon()` gives a notification an icon with a name [Icons](../styling/icons.md#naming-an-icon) explains, in place of the one its status draws.
`iconColor()` sets the icon's color, with a value [Icons](../styling/icons.md#coloring-an-icon) lists.
The icon takes the color of the status unless `iconColor()` sets one, and without a status it is gray.
The example draws Heroicons' envelope icon in the `info` color.

<Example name="notifications/notification/icon" />

The closure only sends the notification, where an application sends the message before it.

## Coloring the notification

`color()` tints the background and the outline of a notification with a palette, and leaves the icon's color to the status and `iconColor()`.
[Colors](../styling/colors.md#coloring-a-component) explains the names a color can take.
The example tints a Reminder set notification with the palette named `warning`.

<Example name="notifications/notification/color" />

The closure only sends the notification, where an application stores the reminder before it.
