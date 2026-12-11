---
title: Breadcrumbs
description: Draw a trail of links down to the current page, in any Twig template.
---

`<twig:SylamentSupport:Breadcrumbs>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a trail of links down to the current page.
Write it in any Twig template of your application, a panel page's included.
The header of a resource's page draws the same trail for you, as [Resources](../panels/resources.md#labeling-the-breadcrumbs) explains.

`breadcrumbs` is a map whose keys are the URLs and whose values are the labels, in the order the trail reads.
The example draws a trail from the dashboard to a post being edited, each crumb a link.

<Example name="support/breadcrumbs/breadcrumbs" />

A chevron separates the crumbs, and points the other way in a right-to-left layout.
Naming another icon for the `breadcrumbs.separator` and `breadcrumbs.separator.rtl` aliases replaces the chevrons, as [Icons](../styling/icons.md#replacing-sylaments-icons) explains.

The last crumb takes `aria-current="page"`, which marks it as the current page for assistive technology.

Every other attribute you give the tag lands on its `<nav>` element, which assistive technology names Breadcrumbs unless you set `aria-label`.

## Adding a crumb without a link

A `breadcrumbs` key made only of digits, such as `0`, draws its crumb as plain text instead of a link.
The example draws the same trail with the current post as plain text, since the user is already on that page.

<Example name="support/breadcrumbs/without-link" />
