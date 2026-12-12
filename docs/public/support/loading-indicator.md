---
title: Loading indicator
description: Draw a spinning loading indicator, in a size you choose, in any Twig template.
---

`<twig:SylamentSupport:LoadingIndicator>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a spinner, the graphic that tells the user something is loading.
Write it in any Twig template of your application, a panel page's included.
A lazy-loaded table draws the same spinner for you while its records load, as [Records](../tables/records.md#loading-the-records-lazily) explains.
A class of your own replaces the spinner everywhere, as [Overriding a component](../customization/components.md#replacing-the-loading-indicator) explains.

The spinner turns for as long as it is on the page, and stands still when the user's system asks for reduced motion.

The tag takes no body.
The example draws a spinner in the default size.

<Example name="support/loading-indicator/loading-indicator" />

## Sizing the indicator

`size` makes the indicator smaller or larger, from `'xs'` through `'sm'`, the default `'md'` and `'lg'` to `'xl'` and `'2xl'`.
The example draws the six sizes from the smallest to the largest.

<Example name="support/loading-indicator/size" />
