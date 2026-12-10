---
title: Fieldset
description: Group inputs under a legend in any Twig template.
---

`<twig:SylamentSupport:Fieldset>` is a [Twig component](https://symfony.com/bundles/ux-twig-component/current/index.html) of the support package (`sylament/support`) that draws a group of inputs in a bordered `<fieldset>` under a legend.
Write it in any Twig template of your application, a panel page's included.
The schemas package's [Fieldset](../schemas/fieldset.md) component draws the same fieldset for you.

`label` sets the legend, and the tag's body is the content under it, laid out as you write it.
The example draws an Address fieldset around two inputs, which a grid with a gap stacks.

<Example name="support/fieldset/fieldset" />

Every other attribute you give the tag lands on the `<fieldset>`.

A fieldset without a label, or with a blank one, draws no legend.

Write a `<twig:block name="label">` in the tag's body to give the legend markup, since `label` prints a string escaped.
The example draws a Shipping address legend with an emphasized note.

<Example name="support/fieldset/label-block" />

## Marking the fieldset as required

`required` draws an asterisk after the label.
The example draws an Address fieldset whose legend ends in an asterisk.

<Example name="support/fieldset/required" />

## Hiding the label

`labelHidden` hides the legend on the screen and leaves it to screen readers, which read it as the group's name.
The example draws an Address fieldset with no visible legend.

<Example name="support/fieldset/label-hidden" />

## Removing the container

`:contained="false"` drops the border and the padding around the content, and keeps the space above it.
The example draws an Address fieldset with no border.

<Example name="support/fieldset/contained" />
