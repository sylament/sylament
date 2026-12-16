---
title: Text
description: Translate a label, write HTML in it or render it from a Twig template.
---

The support package (`sylament/support`) lets a text you pass to a component's method be a translatable message, HTML or a Twig template.

A string is shown as written.
To translate a text instead, pass a message made by Symfony's `t()`, and the component translates it when it renders.
The example labels a title field with the message `Headline`, and the user reads its translation.

<Example name="support/text/message" />

The preview has no translations, so the label shows its message as written.

## Translating a text

A text that implements Symfony's `TranslatableInterface`, such as the message `t()` returns, is translated by the component into the locale of the current request.

The component uses your application's translator, so a message takes its parameters and its domain as Symfony's [Translations](https://symfony.com/doc/current/translation.html) documentation describes.
The example passes 60 to its helper text as the `%count%` parameter, and the user reads "Up to 60 characters".

<Example name="support/text/parameters" />

A text an enum returns for its cases can be a message too, as [Enums](enums.md#labeling-the-cases) shows.

A field's `translateLabel()` translates a string label instead, as [Field features](../forms/fields.md#labeling-a-field) shows.

## Writing HTML in a text

A string is escaped, so HTML in it shows as its tags.
Wrap the HTML in a Twig `Markup` to show it as HTML.

A field's `label()`, `helperText()` and `hint()`, and a section's or a table's `heading()` and `description()`, take a `Markup`, as does any method whose signature declares it.
[Table](../tables/table.md#giving-the-table-a-heading) explains a table's `heading()` and `description()`.
The example puts emphasis in a helper text, and the user reads "title case" in italics.

<Example name="support/text/markup" />

> [!WARNING]
> A `Markup` is printed as it is, so build one only from HTML you wrote, never from text a user entered.

[Select](../forms/select.md#allowing-html-in-option-labels)'s `allowHtml()` shows its string option labels as HTML.

A notification's `title()` and `body()` keep the safe HTML of a string, as [Notification](../notifications/notification.md#writing-the-title-and-the-body) explains.

## Rendering a template as a text

`template()` returns a `Template` that names a Twig template and its context, and a method that takes one text as a `Markup` takes it too.
So does each text of an array, such as an option's description in `descriptions()` or its label in `options()`.

The component renders the template when it reads the text, once per request.
The template sees the context you give it and Twig's globals, such as `app`.
A closure that returns `template()` renders the template each time the component reads the text.
A text that must show a change made later in the request therefore takes such a closure.

The example renders a helper text from `templates/post/title_help.html.twig`, giving it 60 as `limit`.
The user reads "Up to 60 characters, in title case." with the number in bold.

<Example name="support/text/template" no-preview />

The template is an ordinary Twig template of your application:

```twig
{# templates/post/title_help.html.twig #}
Up to <strong>{{ limit }}</strong> characters, in title case.
```
