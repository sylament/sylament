---
title: Rendering a schema in a Live Component
description: Place Sylament's form fields and layout components in a Live Component of your own, outside a panel.
---

A schema holds Sylament's form fields and layout components, and any [Live Component](https://symfony.com/bundles/ux-live-component/current/index.html) of your application can render one.
A form then sits in your own pages, without a panel.
The component implements `InteractsWithSchemas`, uses the `HasSchemas` trait, and keeps the schema's values in a writable property.
The example is a contact form whose "Send" button checks its three fields and hands their values to your code.

<Example name="live-components/schemas/component" no-preview />

`schemas()` names the component's schemas, and the method of each name, here `form()`, receives that schema and returns it with its components.
`statePath('data')` keeps the fields' values in the `$data` property, which must be writable, because the browser writes into it each value the user types.
`mount()` fills the schema once with `getSchema('form')->fill()`, which gives `$data` a key for each field and applies their defaults.
Without it, the browser cannot write the first value the user types.
`getSchema('form')->getState()` checks the fields' constraints and returns their values, keyed by field name, or shows each violation beneath its field and stops the action.
Render the component in any template of your application with `<twig:ContactForm />`.
`submit()` runs on your server through the live route under `/_components`, which an `access_control` rule on the page's path does not reach.
A rule on `/_components` covers every Live Component, so a component that only some users may use checks access in its own actions.

## Rendering the schema in the template

`sy_render_schema()` renders the schema of the name it is given in the component's template, `templates/components/ContactForm.html.twig` by Symfony UX's convention.
The `<form>` element around it sends a click on "Send" to the `submit()` action.

<Example name="live-components/schemas/template" no-preview />

> [!WARNING]
> Without `novalidate` on the `<form>`, the browser checks a `required()` field on its own and blocks the submit.
> The request then never reaches your server, and the field's message never shows.

## Loading Sylament's stylesheet

`sylament_styles()` adds Sylament's stylesheet to a page, and every page that shows a schema needs it.
Place it in the `<head>` of your base template, before your own stylesheets, so that yours override it:

```twig
{# templates/base.html.twig #}
<head>
    <meta charset="UTF-8">
    {{ sylament_styles() }}
    {% block stylesheets %}{% endblock %}
    {% block javascripts %}
        {% block importmap %}{{ importmap('app') }}{% endblock %}
    {% endblock %}
</head>
```

`sylament:install --scaffold` reminds you when `templates/base.html.twig` lacks it, as [Installation](../getting-started/installation.md#installing-sylament-without-a-panel) shows.
The fields' JavaScript needs no line of its own: your application's `importmap('app')` loads the Stimulus controllers that Symfony Flex registered with Sylament's packages.
